<?php

namespace App\Application\Pedidos;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\PedidoRepository;
use App\Domain\Enums\PerfilUsuario;
use App\Domain\Enums\StatusPedido;
use App\Domain\Exceptions\PedidoNaoCancelavelException;
use App\Domain\Exceptions\SemPermissaoException;
use App\Domain\Models\Pedido;
use App\Domain\Models\Usuario;
use Illuminate\Support\Facades\DB;

/**
 * Caso de uso: cancelar um pedido e devolver os itens ao estoque.
 * Cliente cancela o próprio pedido só enquanto o pagamento não foi concluído; Atendente e Gerente, até a entrega.
 */
class CancelarPedido
{
    public function __construct(
        private readonly ConsultarPedido $consultar,
        private readonly PedidoRepository $pedidos,
        private readonly EstornarEstoquePedido $estornar,
        private readonly ReverterPontosPedido $reverterPontos,
        private readonly AuditoriaRegistrador $auditoria,
    ) {
    }

    public function executar(int $id, string $motivo, Usuario $usuario): Pedido
    {
        // Já valida que o pedido existe (404) e que está no escopo do usuário (403).
        $pedido = $this->consultar->executar($id, $usuario);
        $atual = $pedido->status;

        if (! $atual->podeIrPara(StatusPedido::CANCELADO)) {
            throw new PedidoNaoCancelavelException($atual);
        }

        if ($usuario->perfil === PerfilUsuario::CLIENTE && ! $atual->aguardaPagamento()) {
            throw new SemPermissaoException('Depois do pagamento, só a equipe da loja pode cancelar o pedido.');
        }

        DB::transaction(function () use ($pedido, $atual, $motivo, $usuario) {
            // Se outra requisição cancelou/alterou o pedido no meio do caminho, nada é estornado de novo.
            if (! $this->pedidos->mudarStatusSe($pedido, $atual, StatusPedido::CANCELADO)) {
                throw new PedidoNaoCancelavelException($pedido->fresh()->status);
            }

            $this->estornar->executar($pedido, $usuario->id, 'Cancelamento: ' . $motivo);
            $this->reverterPontos->executar($pedido);

            $this->auditoria->registrar(
                'pedido.cancelado',
                'pedidos',
                $pedido->id,
                ['status' => $atual->value],
                ['status' => StatusPedido::CANCELADO->value, 'motivo' => $motivo],
                $usuario->id,
            );
        });

        return $pedido->refresh();
    }
}
