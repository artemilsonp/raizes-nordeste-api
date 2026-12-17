<?php

namespace App\Infrastructure\Auditoria;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Models\Auditoria;

/** Implementação do registro de auditoria em banco (tabela auditorias). */
class AuditoriaLogger implements AuditoriaRegistrador
{
    public function registrar(
        string $acao,
        string $entidade,
        ?int $entidadeId = null,
        ?array $antes = null,
        ?array $depois = null,
        ?int $usuarioId = null,
    ): void {
        $request = request();

        Auditoria::create([
            // Quem fez a ação: o usuário informado ou, se omitido, o autenticado na requisição.
            'usuario_id' => $usuarioId ?? $request?->user()?->getAuthIdentifier(),
            'acao' => $acao,
            'entidade' => $entidade,
            'entidade_id' => $entidadeId,
            'dados_antes' => $antes,
            'dados_depois' => $depois,
            // IP de origem da ação, para rastreabilidade.
            'ip' => $request?->ip(),
        ]);
    }
}
