<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EstoqueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'produtoId' => $this->produto_id,
            'nome' => $this->produto->nome,
            'categoria' => $this->produto->categoria,
            'quantidade' => (int) $this->quantidade,
            'estoqueMinimo' => (int) $this->estoque_minimo,
            'abaixoDoMinimo' => $this->abaixoDoMinimo(),
        ];
    }
}
