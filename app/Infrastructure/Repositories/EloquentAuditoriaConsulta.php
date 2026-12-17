<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Contracts\AuditoriaConsulta;
use App\Domain\Models\Auditoria;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentAuditoriaConsulta implements AuditoriaConsulta
{
    public function listar(array $filtros, int $pagina, int $limite): LengthAwarePaginator
    {
        return Auditoria::query()
            ->with('usuario:id,nome,perfil')
            ->when($filtros['acao'], fn ($q, $v) => $q->where('acao', $v))
            ->when($filtros['entidade'], fn ($q, $v) => $q->where('entidade', $v))
            ->when($filtros['entidadeId'], fn ($q, $v) => $q->where('entidade_id', $v))
            ->when($filtros['usuarioId'], fn ($q, $v) => $q->where('usuario_id', $v))
            ->when($filtros['de'], fn ($q, $v) => $q->where('criado_em', '>=', $v . ' 00:00:00'))
            ->when($filtros['ate'], fn ($q, $v) => $q->where('criado_em', '<=', $v . ' 23:59:59'))
            ->orderByDesc('id') // mais recentes primeiro
            ->paginate($limite, ['*'], 'page', $pagina);
    }
}
