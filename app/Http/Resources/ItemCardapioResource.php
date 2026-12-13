<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemCardapioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'produtoId' => $this->produto_id,
            'nome' => $this->produto->nome,
            'categoria' => $this->produto->categoria,
            'precoUnidade' => (float) $this->preco_unidade,
            'disponivel' => (bool) $this->disponivel,
            'vigenteDe' => $this->vigente_de?->toDateString(),
            'vigenteAte' => $this->vigente_ate?->toDateString(),
        ];
    }
}
