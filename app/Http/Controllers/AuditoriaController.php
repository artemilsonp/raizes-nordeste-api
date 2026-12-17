<?php

namespace App\Http\Controllers;

use App\Application\Auditoria\ConsultarAuditorias;
use App\Http\Requests\ListarAuditoriasRequest;
use App\Http\Resources\AuditoriaResource;
use App\Http\Support\RespostaPaginada;
use Illuminate\Http\JsonResponse;

class AuditoriaController extends Controller
{
    public function index(ListarAuditoriasRequest $request, ConsultarAuditorias $consultar): JsonResponse
    {
        $pagina = $consultar->executar($request->filtros(), $request->pagina(), $request->limite());

        return RespostaPaginada::de($pagina, AuditoriaResource::class);
    }
}
