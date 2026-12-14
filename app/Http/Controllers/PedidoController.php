<?php

namespace App\Http\Controllers;

use App\Application\Pedidos\AtualizarStatusPedido;
use App\Application\Pedidos\ConsultarPedido;
use App\Application\Pedidos\CriarPedido;
use App\Application\Pedidos\ListarPedidos;
use App\Http\Requests\AtualizarStatusPedidoRequest;
use App\Http\Requests\CriarPedidoRequest;
use App\Http\Requests\ListarPedidosRequest;
use App\Http\Resources\PedidoResource;
use App\Http\Resources\PedidoResumoResource;
use App\Http\Support\RespostaPaginada;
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

    public function index(ListarPedidosRequest $request, ListarPedidos $listar): JsonResponse
    {
        $pagina = $listar->executar($request->filtros(), $request->pagina(), $request->limite(), $request->user());

        return RespostaPaginada::de($pagina, PedidoResumoResource::class);
    }

    public function show(int $id, Request $request, ConsultarPedido $consultar): PedidoResource
    {
        return new PedidoResource($consultar->executar($id, $request->user()));
    }

    public function atualizarStatus(int $id, AtualizarStatusPedidoRequest $request, AtualizarStatusPedido $atualizar): JsonResponse
    {
        $pedido = $atualizar->executar($id, $request->novoStatus(), $request->user());

        return response()->json([
            'id' => $pedido->id,
            'status' => $pedido->status->value,
            'atualizadoEm' => $pedido->atualizado_em?->toIso8601String(),
        ]);
    }
}
