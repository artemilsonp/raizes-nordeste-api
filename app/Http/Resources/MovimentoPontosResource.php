<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Linha do histórico de pontos: positivo = crédito (acúmulo/estorno), negativo = débito (resgate). */
class MovimentoPontosResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo->value,
            'pontos' => $this->pontos,
            'saldoApos' => $this->saldo_apos,
            'pedidoId' => $this->pedido_id,
            'criadoEm' => $this->criado_em?->toIso8601String(),
        ];
    }
}
