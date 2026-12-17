<?php

namespace App\Domain\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Consulta dos registros de auditoria (a gravação fica em AuditoriaRegistrador). */
interface AuditoriaConsulta
{
    /**
     * @param array{acao: ?string, entidade: ?string, entidadeId: ?int, usuarioId: ?int, de: ?string, ate: ?string} $filtros
     */
    public function listar(array $filtros, int $pagina, int $limite): LengthAwarePaginator;
}
