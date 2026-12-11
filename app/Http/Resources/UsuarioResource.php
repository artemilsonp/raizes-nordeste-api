<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Expõe apenas o necessário: nunca senha, hash ou dados de outros titulares. */
class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'email' => $this->email,
            'perfil' => $this->perfil->value,
            'unidadeId' => $this->unidade_id,
            'consentimentoFidelidade' => (bool) $this->consentimento_fidelidade,
        ];
    }
}
