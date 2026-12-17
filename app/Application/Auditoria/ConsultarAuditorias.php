<?php

namespace App\Application\Auditoria;

use App\Domain\Contracts\AuditoriaConsulta;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Caso de uso: o Gerente consulta o registro de ações sensíveis, com filtros e paginação. */
class ConsultarAuditorias
{
    public function __construct(private readonly AuditoriaConsulta $auditorias)
    {
    }

    /** @param array{acao: ?string, entidade: ?string, entidadeId: ?int, usuarioId: ?int, de: ?string, ate: ?string} $filtros */
    public function executar(array $filtros, int $pagina, int $limite): LengthAwarePaginator
    {
        return $this->auditorias->listar($filtros, $pagina, $limite);
    }
}
