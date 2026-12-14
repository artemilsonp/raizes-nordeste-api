<?php

namespace App\Http\Controllers;

use App\Application\Pedidos\ConsultarPedido;
use App\Application\Pedidos\CriarPedido;
use App\Http\Requests\CriarPedidoRequest;
use App\Http\Resources\PedidoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PedidoController extends Controller
{
    /** 201 quando cria; 200 quando a mesma Idempotency-Key já havia criado o pedido. */
    public function store(CriarPedidoRequest $request, CriarPedido $criar): JsonResponse
    {
        $resultado = $criar->executar(
            $request->validated(),
            $request->user(),
            $request->chaveIdempotencia(),
            $request->simulacaoPagamento(),
        );

        return (new PedidoResource($resultado['pedido']))
            ->response()
            ->setStatusCode($resultado['repetido'] ? 200 : 201)
            ->header('Idempotency-Key', $resultado['chave']);
    }

    public function show(int $id, Request $request, ConsultarPedido $consultar): PedidoResource
    {
        return new PedidoResource($consultar->executar($id, $request->user()));
    }
}
