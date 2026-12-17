<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Contracts\PedidoRepository;
use App\Domain\Enums\StatusPedido;
use App\Domain\Models\Pagamento;
use App\Domain\Models\Pedido;
use App\Domain\Pagamento\ResultadoPagamento;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentPedidoRepository implements PedidoRepository
{
    public function porChave(string $chaveIdempotencia): ?Pedido
    {
        // RN06 (idempotência): localiza o pedido já criado com a mesma chave, para não duplicar.
        return Pedido::with(['itens', 'pagamentos'])->where('chave_idempotencia', $chaveIdempotencia)->first();
    }

    public function porId(int $id): ?Pedido
    {
        return Pedido::with(['itens', 'pagamentos'])->find($id);
    }

    public function criar(array $dados, array $itens): Pedido
    {
        $pedido = Pedido::create($dados);

        foreach ($itens as $item) {
            $pedido->itens()->create($item);
        }

        return $pedido->load(['itens', 'pagamentos']);
    }

    public function listar(array $filtros, int $pagina, int $limite): LengthAwarePaginator
    {
        return Pedido::query()
            ->when($filtros['clienteId'] ?? null, fn ($q, $v) => $q->where('cliente_id', $v))
            ->when($filtros['unidadeId'] ?? null, fn ($q, $v) => $q->where('unidade_id', $v))
            ->when($filtros['canalPedido'] ?? null, fn ($q, $v) => $q->where('canal_pedido', $v))
            ->when($filtros['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            // Mais recentes primeiro. O escopo por perfil (cliente, unidade) é definido no caso de uso ListarPedidos.
            ->orderByDesc('id')
            ->paginate($limite, ['*'], 'page', $pagina);
    }

    public function salvar(Pedido $pedido): void
    {
        $pedido->save();
    }

    public function mudarStatusSe(Pedido $pedido, StatusPedido $de, StatusPedido $para): bool
    {
        // Troca de status condicional e atômica: só atualiza se o pedido ainda estiver no status esperado ($de).
        // Assim, duas requisições simultâneas (ex.: dois cancelamentos) não aplicam a mesma transição duas vezes;
        // quem perder a disputa recebe false e o caso de uso responde 409.
        $linhas = Pedido::where('id', $pedido->id)
            ->where('status', $de->value)
            ->update(['status' => $para->value, 'atualizado_em' => now()]);

        return $linhas === 1;
    }

    public function registrarPagamento(Pedido $pedido, ResultadoPagamento $resultado, string $chaveIdempotencia): Pagamento
    {
        // Registra a tentativa de pagamento: status, id da transação mock e resposta do gateway (rastreabilidade).
        // A chave de idempotência por tentativa impede gravar duas vezes a mesma tentativa.
        return Pagamento::create([
            'pedido_id' => $pedido->id,
            'valor' => $pedido->total,
            'status' => $resultado->status,
            'transacao_externa' => $resultado->transacaoExterna,
            'payload_resposta' => array_merge($resultado->payload, ['motivo' => $resultado->motivo]),
            'chave_idempotencia' => $chaveIdempotencia,
        ]);
    }

    public function contarPagamentos(Pedido $pedido): int
    {
        return Pagamento::where('pedido_id', $pedido->id)->count();
    }
}
