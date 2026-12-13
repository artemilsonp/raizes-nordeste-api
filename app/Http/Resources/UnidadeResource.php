<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnidadeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'cidade' => $this->cidade,
            'uf' => $this->uf,
            'regiao' => $this->regiao,
            'formato' => $this->formato->value,
            'ativa' => (bool) $this->ativa,
        ];
    }
}
