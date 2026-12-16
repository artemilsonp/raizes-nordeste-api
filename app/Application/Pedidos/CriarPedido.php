<?php

namespace App\Application\Pedidos;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\CatalogoRepository;
use App\Domain\Contracts\EstoqueRepository;
use App\Domain\Contracts\FidelidadeRepository;
use App\Domain\Contracts\PedidoRepository;
use App\Domain\Enums\CanalPedido;
use App\Domain\Enums\PerfilUsuario;
use App\Domain\Enums\StatusPedido;
use App\Domain\Enums\TipoMovimentoEstoque;
use App\Domain\Enums\TipoMovimentoPontos;
use App\Domain\Exceptions\ConsentimentoAusenteException;
use App\Domain\Exceptions\EstoqueInsuficienteException;
use App\Domain\Exceptions\ProdutoNaoEncontradoException;
use App\Domain\Exceptions\RegraDeNegocioException;
use App\Domain\Exceptions\SaldoPontosInsuficienteException;
use App\Domain\Exceptions\SemPermissaoException;
use App\Domain\Exceptions\UnidadeNaoEncontradaException;
use App\Domain\Models\Pedido;
use App\Domain\Models\Usuario;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Caso de uso central do Fluxo A: criar o pedido, reservar o estoque e solicitar o pagamento simulado.
 *
 * Regras: canal obrigatório (RN01), preço congelado (RN02), só vende produto vigente e com saldo (RN03),
 * pedido e baixa de estoque na mesma transação (RN04), pagamento desacoplado (RN05) e idempotência (RN06).
 */
class CriarPedido
{
    public function __construct(
        private readonly PedidoRepository $pedidos,
        private readonly CatalogoRepository $catalogo,
        private readonly EstoqueRepository $estoques,
        private readonly FidelidadeRepository $fidelidade,
        private readonly ProcessarPagamentoPedido $pagamento,
        private readonly AuditoriaRegistrador $auditoria,
    ) {
    }

    /**
     * @param array<string, mixed> $dados
     * @return array{pedido: Pedido, repetido: bool, chave: string}
     */
    public function executar(array $dados, Usuario $usuario, ?string $chaveCliente, ?string $simulacaoPagamento): array
    {
        $unidadeId = (int) $dados['unidadeId'];

        $unidade = $this->catalogo->unidadePorId($unidadeId);
        if ($unidade === null || ! $unidade->ativa) {
            throw new UnidadeNaoEncontradaException();
        }

        // Atendente só registra pedidos da unidade em que trabalha.
        if ($usuario->perfil === PerfilUsuario::ATENDENTE && (int) $usuario->unidade_id !== $unidadeId) {
            throw new SemPermissaoException('O atendente só registra pedidos da sua própria unidade.');
        }

        // Cliente: o titular vem sempre do token. Atendente/Gerente podem informar o cliente (ou nenhum, no balcão).
        $clienteId = $usuario->perfil === PerfilUsuario::CLIENTE
            ? $usuario->id
            : (isset($dados['clienteId']) ? (int) $dados['clienteId'] : null);

        // A chave é guardada junto do id do usuário, para que duas pessoas nunca colidam na mesma chave.
        $chaveCliente ??= (string) Str::uuid();
        $chave = "{$usuario->id}:{$chaveCliente}";

        $existente = $this->pedidos->porChave($chave);
        if ($existente !== null) {
            return ['pedido' => $existente, 'repetido' => true, 'chave' => $chaveCliente];
        }

        $linhas = $this->agruparItens($dados['itens']);

        // Resgate de pontos: exige um cliente identificado e com consentimento (RN07).
        $resgate = (int) ($dados['resgatarPontos'] ?? 0);
        if ($resgate > 0) {
            $this->validarResgate($clienteId);
        }

        try {
            $pedido = DB::transaction(
                fn () => $this->registrarPedido($dados, $linhas, $unidadeId, $clienteId, $chave, $usuario, $resgate)
            );
        } catch (UniqueConstraintViolationException $e) {
            // Duas requisições com a mesma chave chegaram ao mesmo tempo: vale a que gravou primeiro.
            $existente = $this->pedidos->porChave($chave) ?? throw $e;

            return ['pedido' => $existente, 'repetido' => true, 'chave' => $chaveCliente];
        }

        $this->auditoria->registrar(
            'pedido.criado',
            'pedidos',
            $pedido->id,
            null,
            [
                'canalPedido' => $pedido->canal_pedido->value,
                'unidadeId' => $unidadeId,
                'desconto' => (float) $pedido->desconto,
                'total' => (float) $pedido->total,
                'pontosResgatados' => $resgate,
            ],
            $usuario->id,
        );

        // Pedido já confirmado no banco; agora o pagamento (simulado) decide o próximo status.
        $this->pagamento->executar($pedido, $simulacaoPagamento, $usuario->id);

        return ['pedido' => $pedido->fresh(['itens', 'pagamentos']), 'repetido' => false, 'chave' => $chaveCliente];
    }

    /**
     * Junta linhas repetidas do mesmo produto e ordena por produto (ordem fixa evita bloqueios cruzados).
     *
     * @param array<int, array{produtoId: int, quantidade: int}> $itens
     * @return array<int, array{produtoId: int, quantidade: int, indice: int}>
     */
    private function agruparItens(array $itens): array
    {
        $agrupados = [];

        foreach (array_values($itens) as $indice => $item) {
            $produtoId = (int) $item['produtoId'];

            if (isset($agrupados[$produtoId])) {
                $agrupados[$produtoId]['quantidade'] += (int) $item['quantidade'];
                continue;
            }

            $agrupados[$produtoId] = [
                'produtoId' => $produtoId,
                'quantidade' => (int) $item['quantidade'],
                'indice' => $indice,
            ];
        }

        ksort($agrupados);

        return array_values($agrupados);
    }

    /**
     * Tudo ou nada: se qualquer item falhar, nenhum pedido nem baixa de estoque é gravado.
     *
     * @param array<string, mixed> $dados
     * @param array<int, array{produtoId: int, quantidade: int, indice: int}> $linhas
     */
    private function registrarPedido(array $dados, array $linhas, int $unidadeId, ?int $clienteId, string $chave, Usuario $usuario, int $resgate): Pedido
    {
        // 1) Valida cada produto no cardápio vigente da unidade e congela o preço (RN02, RN03).
        $itens = [];
        $subtotal = 0.0;

        foreach ($linhas as $linha) {
            $produto = $this->catalogo->produtoPorId($linha['produtoId']);
            $itemCardapio = $this->catalogo->itemCardapio($unidadeId, $linha['produtoId']);

            if ($produto === null || ! $produto->ativo || $itemCardapio === null || ! $itemCardapio->estaVigente()) {
                throw new ProdutoNaoEncontradoException(
                    "O produto {$linha['produtoId']} não está disponível no cardápio da unidade {$unidadeId}."
                );
            }

            $preco = round((float) $itemCardapio->preco_unidade, 2);
            $totalLinha = round($preco * $linha['quantidade'], 2);
            $subtotal += $totalLinha;

            $itens[] = [
                'produto_id' => $linha['produtoId'],
                'quantidade' => $linha['quantidade'],
                'preco_unitario' => $preco,
                'subtotal' => $totalLinha,
            ];
        }

        $subtotal = round($subtotal, 2);

        // Resgate: cada bloco de pontos vira um desconto fixo (config/raizes.php). O desconto não pode passar do subtotal.
        $desconto = 0.0;
        if ($resgate > 0) {
            $desconto = round(intdiv($resgate, (int) config('raizes.fidelidade.pontos_para_resgate'))
                * (float) config('raizes.fidelidade.desconto_por_resgate'), 2);

            if ($desconto > $subtotal) {
                $texto = number_format($desconto, 2, ',', '.');
                throw new RegraDeNegocioException(
                    'RESGATE_ACIMA_DO_PEDIDO',
                    "O resgate geraria R$ {$texto} de desconto, mais do que o valor do pedido.",
                    422,
                    [['campo' => 'resgatarPontos', 'mensagem' => 'Reduza a quantidade de pontos resgatados.']],
                );
            }
        }

        // 2) Grava o pedido aguardando pagamento.
        $pedido = $this->pedidos->criar([
            'cliente_id' => $clienteId,
            'unidade_id' => $unidadeId,
            'canal_pedido' => CanalPedido::from($dados['canalPedido']),
            'status' => StatusPedido::AGUARDANDO_PAGAMENTO,
            'subtotal' => $subtotal,
            'desconto' => $desconto,
            'total' => round($subtotal - $desconto, 2),
            'forma_pagamento' => $dados['formaPagamento'] ?? 'MOCK',
            'chave_idempotencia' => $chave,
        ], $itens);

        // 3) Baixa o estoque por UPDATE condicional atômico (nunca fica negativo) e registra o movimento (RN04).
        foreach ($linhas as $linha) {
            $estoque = $this->estoques->porUnidadeProduto($unidadeId, $linha['produtoId']);

            if ($estoque === null || ! $this->estoques->baixar($estoque->id, $linha['quantidade'])) {
                $saldo = $estoque !== null ? $this->estoques->saldo($estoque->id) : 0;

                throw new EstoqueInsuficienteException($linha['produtoId'], $unidadeId, $saldo, $linha['indice']);
            }

            $this->estoques->registrarMovimento(
                $estoque->id,
                TipoMovimentoEstoque::SAIDA,
                $linha['quantidade'],
                "Pedido #{$pedido->id}",
                $usuario->id,
                $pedido->id,
            );
        }

        // 4) Debita os pontos resgatados na mesma transação: se faltar saldo, o pedido inteiro é desfeito.
        if ($resgate > 0) {
            $conta = $this->fidelidade->garantirConta((int) $clienteId);

            if ($this->fidelidade->debitar($conta, $resgate, TipoMovimentoPontos::RESGATE, $pedido->id) === null) {
                throw new SaldoPontosInsuficienteException($this->fidelidade->saldo($conta));
            }
        }

        return $pedido;
    }

    /** O resgate só vale para um cliente identificado, com consentimento ativo. */
    private function validarResgate(?int $clienteId): void
    {
        if ($clienteId === null) {
            throw new RegraDeNegocioException(
                'VALIDACAO_FALHOU',
                'Os dados enviados são inválidos.',
                422,
                [['campo' => 'resgatarPontos', 'mensagem' => 'Informe o clienteId para resgatar pontos.']],
            );
        }

        $titular = Usuario::find($clienteId);
        if ($titular === null || ! $titular->consentimento_fidelidade || $titular->estaAnonimizado()) {
            throw new ConsentimentoAusenteException();
        }
    }
}
