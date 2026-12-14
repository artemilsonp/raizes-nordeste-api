<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Item de listagem de pedidos: só o essencial, sem itens nem pagamento. */
class PedidoResumoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'canalPedido' => $this->canal_pedido->value,
            'unidadeId' => $this->unidade_id,
            'status' => $this->status->value,
            'total' => (float) $this->total,
            'criadoEm' => $this->criado_em?->toIso8601String(),
        ];
    }
}
