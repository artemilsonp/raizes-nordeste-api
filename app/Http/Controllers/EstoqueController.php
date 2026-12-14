<?php

namespace App\Http\Controllers;

use App\Application\Estoque\ConsultarEstoque;
use App\Application\Estoque\MovimentarEstoque;
use App\Http\Requests\ConsultaEstoqueRequest;
use App\Http\Requests\MovimentoEstoqueRequest;
use App\Http\Resources\EstoqueResource;
use App\Http\Support\RespostaPaginada;
use Illuminate\Http\JsonResponse;

class EstoqueController extends Controller
{
    public function index(ConsultaEstoqueRequest $request, ConsultarEstoque $consulta): JsonResponse
    {
        $lista = $consulta->executar(
            $request->user(),
            $request->unidadeId(),
            $request->pagina(),
            $request->limite(),
            $request->abaixoDoMinimo(),
        );

        return RespostaPaginada::de($lista, EstoqueResource::class);
    }

    public function movimentar(MovimentoEstoqueRequest $request, MovimentarEstoque $movimentar): JsonResponse
    {
        $resultado = $movimentar->executar($request->validated(), $request->user());
        $movimento = $resultado['movimento'];

        return response()->json([
            'id' => $movimento->id,
            'unidadeId' => $resultado['unidadeId'],
            'produtoId' => $resultado['produtoId'],
            'tipo' => $movimento->tipo->value,
            'quantidade' => $movimento->quantidade,
            'saldoApos' => $resultado['saldoApos'],
        ], 201);
    }
}
