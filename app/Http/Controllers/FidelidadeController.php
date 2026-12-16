<?php

namespace App\Http\Controllers;

use App\Application\Fidelidade\ConsultarFidelidade;
use App\Http\Requests\ConsultaFidelidadeRequest;
use App\Http\Resources\MovimentoPontosResource;
use App\Http\Support\RespostaPaginada;
use Illuminate\Http\JsonResponse;

class FidelidadeController extends Controller
{
    public function saldo(ConsultaFidelidadeRequest $request, ConsultarFidelidade $consultar): JsonResponse
    {
        return response()->json($consultar->saldo($request->user(), $request->clienteId()));
    }

    public function historico(ConsultaFidelidadeRequest $request, ConsultarFidelidade $consultar): JsonResponse
    {
        $pagina = $consultar->historico($request->user(), $request->clienteId(), $request->pagina(), $request->limite());

        return RespostaPaginada::de($pagina, MovimentoPontosResource::class);
    }
}
