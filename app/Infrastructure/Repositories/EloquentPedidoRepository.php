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
            ->orderByDesc('id')
            ->paginate($limite, ['*'], 'page', $pagina);
    }

    public function salvar(Pedido $pedido): void
    {
        $pedido->save();
    }

    public function mudarStatusSe(Pedido $pedido, StatusPedido $de, StatusPedido $para): bool
    {
        $linhas = Pedido::where('id', $pedido->id)
            ->where('status', $de->value)
            ->update(['status' => $para->value, 'atualizado_em' => now()]);

        return $linhas === 1;
    }

    public function registrarPagamento(Pedido $pedido, ResultadoPagamento $resultado, string $chaveIdempotencia): Pagamento
    {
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
