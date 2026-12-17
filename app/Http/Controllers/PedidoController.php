<?php

namespace App\Http\Controllers;

use App\Application\Pedidos\AtualizarStatusPedido;
use App\Application\Pedidos\CancelarPedido;
use App\Application\Pedidos\ConsultarPedido;
use App\Application\Pedidos\CriarPedido;
use App\Application\Pedidos\ListarPedidos;
use App\Application\Pedidos\NovaTentativaPagamento;
use App\Http\Requests\AtualizarStatusPedidoRequest;
use App\Http\Requests\CancelarPedidoRequest;
use App\Http\Requests\CriarPedidoRequest;
use App\Http\Requests\ListarPedidosRequest;
use App\Http\Requests\NovoPagamentoRequest;
use App\Http\Resources\PagamentoResource;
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
        // A chave de idempotência (cabeçalho Idempotency-Key) e a simulação do gateway (X-Mock-Pagamento) chegam
        // por cabeçalhos; a regra de negócio fica toda no caso de uso CriarPedido.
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

    public function cancelar(int $id, CancelarPedidoRequest $request, CancelarPedido $cancelar): JsonResponse
    {
        // O motivo do cancelamento é obrigatório e vai para a auditoria; estoque e pontos são devolvidos no caso de uso.
        $pedido = $cancelar->executar($id, $request->validated('motivo'), $request->user());

        return response()->json([
            'id' => $pedido->id,
            'status' => $pedido->status->value,
            'estoqueEstornado' => true,
        ]);
    }

    public function novoPagamento(int $id, NovoPagamentoRequest $request, NovaTentativaPagamento $pagar): JsonResponse
    {
        $pagamento = $pagar->executar($id, $request->simulacaoPagamento(), $request->user());

        // Sem o setStatusCode, o Laravel responderia 201 por ser um registro recém-criado; o contrato (E08) é 200.
        return (new PagamentoResource($pagamento->load('pedido')))->response()->setStatusCode(200);
    }
}
