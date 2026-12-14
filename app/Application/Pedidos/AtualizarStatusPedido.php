<?php

namespace App\Application\Pedidos;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\PedidoRepository;
use App\Domain\Enums\StatusPedido;
use App\Domain\Exceptions\TransicaoInvalidaException;
use App\Domain\Models\Pedido;
use App\Domain\Models\Usuario;

/**
 * Caso de uso: a equipe avança o pedido na linha de produção (EM_PREPARO -> PRONTO -> ENTREGUE).
 * Cancelamento e pagamento têm fluxos próprios, porque mexem em estoque e em cobrança.
 */
class AtualizarStatusPedido
{
    public function __construct(
        private readonly ConsultarPedido $consultar,
        private readonly PedidoRepository $pedidos,
        private readonly AuditoriaRegistrador $auditoria,
    ) {
    }

    public function executar(int $id, StatusPedido $novo, Usuario $usuario): Pedido
    {
        // Já valida que o pedido existe (404) e que está no escopo do usuário (403).
        $pedido = $this->consultar->executar($id, $usuario);
        $atual = $pedido->status;

        if (! $atual->podeIrPara($novo)) {
            throw new TransicaoInvalidaException($atual, $novo);
        }

        if ($novo === StatusPedido::CANCELADO) {
            throw new TransicaoInvalidaException(
                $atual,
                $novo,
                'O cancelamento deve ser feito pelo endpoint de cancelamento do pedido, que devolve o estoque.'
            );
        }

        if ($atual->aguardaPagamento()) {
            throw new TransicaoInvalidaException(
                $atual,
                $novo,
                'O pedido ainda aguarda pagamento; o status só avança depois da aprovação.'
            );
        }

        $pedido->mudarStatus($novo);
        $this->pedidos->salvar($pedido);

        $this->auditoria->registrar(
            'pedido.status_alterado',
            'pedidos',
            $pedido->id,
            ['status' => $atual->value],
            ['status' => $novo->value],
            $usuario->id,
        );

        return $pedido;
    }
}
