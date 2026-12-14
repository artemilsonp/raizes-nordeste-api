<?php

namespace App\Application\Estoque;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\CatalogoRepository;
use App\Domain\Contracts\EstoqueRepository;
use App\Domain\Enums\TipoMovimentoEstoque;
use App\Domain\Exceptions\EstoqueNaoEncontradoException;
use App\Domain\Exceptions\ProdutoNaoEncontradoException;
use App\Domain\Exceptions\SaldoInsuficienteException;
use App\Domain\Exceptions\UnidadeNaoEncontradaException;
use App\Domain\Models\MovimentoEstoque;
use App\Domain\Models\Usuario;
use Illuminate\Support\Facades\DB;

/**
 * Caso de uso: o Gerente registra entrada, saída ou ajuste de estoque de um produto em uma unidade.
 *
 * ENTRADA soma; SAIDA subtrai (nunca deixa o saldo negativo); AJUSTE define o saldo contado
 * (inventário) e, por isso, exige motivo. O estorno de pedido não passa por aqui.
 */
class MovimentarEstoque
{
    public function __construct(
        private readonly EstoqueRepository $estoques,
        private readonly CatalogoRepository $catalogo,
        private readonly AuditoriaRegistrador $auditoria,
    ) {
    }

    /**
     * @param array{unidadeId: int, produtoId: int, tipo: string, quantidade: int, motivo?: ?string} $dados
     * @return array{movimento: MovimentoEstoque, unidadeId: int, produtoId: int, saldoApos: int}
     */
    public function executar(array $dados, Usuario $usuario): array
    {
        $unidadeId = (int) $dados['unidadeId'];
        $produtoId = (int) $dados['produtoId'];
        $tipo = TipoMovimentoEstoque::from($dados['tipo']);
        $quantidade = (int) $dados['quantidade'];
        $motivo = $dados['motivo'] ?? null;

        $this->catalogo->unidadePorId($unidadeId) ?? throw new UnidadeNaoEncontradaException();
        $this->catalogo->produtoPorId($produtoId) ?? throw new ProdutoNaoEncontradoException();
        $estoque = $this->estoques->porUnidadeProduto($unidadeId, $produtoId)
            ?? throw new EstoqueNaoEncontradoException();

        return DB::transaction(function () use ($estoque, $unidadeId, $produtoId, $tipo, $quantidade, $motivo, $usuario) {
            $saldoAntes = $this->estoques->saldo($estoque->id);

            match ($tipo) {
                TipoMovimentoEstoque::ENTRADA => $this->estoques->somar($estoque->id, $quantidade),
                TipoMovimentoEstoque::SAIDA => $this->estoques->baixar($estoque->id, $quantidade)
                    ?: throw new SaldoInsuficienteException(
                        "Saldo insuficiente: há {$saldoAntes} unidade(s) e a saída pede {$quantidade}."
                    ),
                TipoMovimentoEstoque::AJUSTE => $this->estoques->definirSaldo($estoque->id, $quantidade),
                default => throw new \LogicException('Tipo de movimento não permitido nesta operação.'),
            };

            $saldoApos = $this->estoques->saldo($estoque->id);

            $movimento = $this->estoques->registrarMovimento(
                $estoque->id,
                $tipo,
                $quantidade,
                $motivo,
                $usuario->id,
            );

            $this->auditoria->registrar(
                'estoque.movimentado',
                'estoques',
                $estoque->id,
                ['saldo' => $saldoAntes],
                ['saldo' => $saldoApos, 'tipo' => $tipo->value, 'quantidade' => $quantidade, 'motivo' => $motivo],
                $usuario->id,
            );

            return [
                'movimento' => $movimento,
                'unidadeId' => $unidadeId,
                'produtoId' => $produtoId,
                'saldoApos' => $saldoApos,
            ];
        });
    }
}
