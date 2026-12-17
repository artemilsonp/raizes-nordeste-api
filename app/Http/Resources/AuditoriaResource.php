<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Registro de auditoria: quem fez, o quê, em qual entidade, de qual IP e quando. */
class AuditoriaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'acao' => $this->acao,
            'entidade' => $this->entidade,
            'entidadeId' => $this->entidade_id,
            'usuario' => $this->usuario ? [
                'id' => $this->usuario->id,
                'nome' => $this->usuario->nome,
                'perfil' => $this->usuario->perfil->value,
            ] : null,
            'dadosAntes' => $this->dados_antes,
            'dadosDepois' => $this->dados_depois,
            'ip' => $this->ip,
            'criadoEm' => $this->criado_em?->toIso8601String(),
        ];
    }
}
