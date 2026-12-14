<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PedidoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $pagamento = $this->pagamentos->sortByDesc('id')->first();

        return [
            'id' => $this->id,
            'canalPedido' => $this->canal_pedido->value,
            'unidadeId' => $this->unidade_id,
            'clienteId' => $this->cliente_id,
            'status' => $this->status->value,
            'subtotal' => (float) $this->subtotal,
            'desconto' => (float) $this->desconto,
            'total' => (float) $this->total,
            'itens' => $this->itens->map(fn ($item) => [
                'produtoId' => $item->produto_id,
                'quantidade' => $item->quantidade,
                'precoUnitario' => (float) $item->preco_unitario,
            ])->values(),
            'pagamento' => $pagamento === null ? null : [
                'id' => $pagamento->id,
                'status' => $pagamento->status->value,
                'transacaoExterna' => $pagamento->transacao_externa,
                'valor' => (float) $pagamento->valor,
                'motivo' => $pagamento->payload_resposta['motivo'] ?? null,
            ],
            'criadoEm' => $this->criado_em?->toIso8601String(),
        ];
    }
}
