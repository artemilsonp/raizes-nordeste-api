<?php

namespace App\Application\Pedidos;

use App\Domain\Enums\StatusPedido;
use App\Domain\Exceptions\PagamentoNaoPendenteException;
use App\Domain\Exceptions\RegraDeNegocioException;
use App\Domain\Models\Pagamento;
use App\Domain\Models\Usuario;
use Illuminate\Database\UniqueConstraintViolationException;

/** Caso de uso: pagar de novo um pedido que ficou em PAGAMENTO_PENDENTE (por exemplo, após timeout do gateway). */
class NovaTentativaPagamento
{
    public function __construct(
        private readonly ConsultarPedido $consultar,
        private readonly ProcessarPagamentoPedido $processar,
    ) {
    }

    public function executar(int $id, ?string $simulacao, Usuario $usuario): Pagamento
    {
        $pedido = $this->consultar->executar($id, $usuario);

        // Só se paga de novo um pedido pendente (ex.: após timeout do gateway). Em qualquer outro status, 409.
        if ($pedido->status !== StatusPedido::PAGAMENTO_PENDENTE) {
            throw new PagamentoNaoPendenteException($pedido->status);
        }

        try {
            return $this->processar->executar($pedido, $simulacao, $usuario->id);
        } catch (UniqueConstraintViolationException) {
            // Duas tentativas simultâneas geraram a mesma chave de pagamento: só a primeira vale.
            throw new RegraDeNegocioException(
                'PAGAMENTO_EM_ANDAMENTO',
                'Já existe uma tentativa de pagamento em andamento para este pedido.',
                409,
            );
        }
    }
}
