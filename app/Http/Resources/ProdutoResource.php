<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProdutoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'descricao' => $this->descricao,
            'categoria' => $this->categoria,
            'precoBase' => (float) $this->preco_base,
            'sazonal' => (bool) $this->sazonal,
            'ativo' => (bool) $this->ativo,
        ];
    }
}
