<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Resposta de POST /pedidos/{id}/pagamentos (E08). */
class PagamentoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pedidoId' => $this->pedido_id,
            'status' => $this->status->value,
            'motivo' => $this->payload_resposta['motivo'] ?? null,
            'transacaoExterna' => $this->transacao_externa,
            'pedidoStatus' => $this->pedido->status->value,
        ];
    }
}
