<?php

namespace App\Application\Pedidos;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\GatewayPagamento;
use App\Domain\Contracts\PedidoRepository;
use App\Domain\Enums\StatusPagamento;
use App\Domain\Enums\StatusPedido;
use App\Domain\Models\Pagamento;
use App\Domain\Models\Pedido;
use Illuminate\Support\Facades\DB;

/**
 * Solicita o pagamento ao gateway, registra a tentativa e move o pedido conforme o resultado:
 * APROVADO -> EM_PREPARO | RECUSADO -> CANCELADO (com estorno) | TIMEOUT -> PAGAMENTO_PENDENTE.
 * Também será usado na nova tentativa de pagamento de um pedido pendente.
 */
class ProcessarPagamentoPedido
{
    public function __construct(
        private readonly GatewayPagamento $gateway,
        private readonly PedidoRepository $pedidos,
        private readonly EstornarEstoquePedido $estornar,
        private readonly AcumularPontosPedido $acumular,
        private readonly ReverterPontosPedido $reverterPontos,
        private readonly AuditoriaRegistrador $auditoria,
    ) {
    }

    public function executar(Pedido $pedido, ?string $simulacao, ?int $usuarioId): Pagamento
    {
        // O gateway é chamado fora de qualquer transação de banco: uma chamada externa lenta
        // não pode manter o banco travado.
        $resultado = $this->gateway->solicitar((float) $pedido->total, "pedido-{$pedido->id}", $simulacao);

        $pagamento = DB::transaction(function () use ($pedido, $resultado, $usuarioId) {
            $anterior = $pedido->status;
            $tentativa = $this->pedidos->contarPagamentos($pedido) + 1;
            $pagamento = $this->pedidos->registrarPagamento(
                $pedido,
                $resultado,
                "{$pedido->chave_idempotencia}:pag:{$tentativa}",
            );

            switch ($resultado->status) {
                case StatusPagamento::APROVADO:
                    $pedido->mudarStatus(StatusPedido::EM_PREPARO);
                    $this->acumular->executar($pedido);
                    break;

                case StatusPagamento::RECUSADO:
                    $pedido->mudarStatus(StatusPedido::CANCELADO);
                    $this->estornar->executar($pedido, $usuarioId, 'Pagamento recusado');
                    $this->reverterPontos->executar($pedido);
                    $this->auditoria->registrar(
                        'pedido.cancelado',
                        'pedidos',
                        $pedido->id,
                        ['status' => $anterior->value],
                        ['status' => StatusPedido::CANCELADO->value, 'motivo' => 'Pagamento recusado'],
                        $usuarioId,
                    );
                    break;

                case StatusPagamento::TIMEOUT:
                    // Em nova tentativa que também estoura, o pedido já está pendente.
                    if ($pedido->status !== StatusPedido::PAGAMENTO_PENDENTE) {
                        $pedido->mudarStatus(StatusPedido::PAGAMENTO_PENDENTE);
                    }
                    break;

                default:
                    break;
            }

            $this->pedidos->salvar($pedido);

            return $pagamento;
        });

        $pedido->load('pagamentos');

        return $pagamento;
    }
}
