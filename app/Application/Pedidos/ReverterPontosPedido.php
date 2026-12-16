<?php

namespace App\Application\Pedidos;

use App\Domain\Contracts\FidelidadeRepository;
use App\Domain\Enums\TipoMovimentoPontos;
use App\Domain\Models\Pedido;

/**
 * Quando o pedido é cancelado: devolve os pontos que o cliente resgatou e retira os que o pedido havia gerado.
 * Cada pedido é revertido uma única vez.
 */
class ReverterPontosPedido
{
    public function __construct(private readonly FidelidadeRepository $fidelidade)
    {
    }

    public function executar(Pedido $pedido): void
    {
        if ($pedido->cliente_id === null) {
            return;
        }

        $movimentos = $this->fidelidade->movimentosDoPedido($pedido->id);
        if ($movimentos->isEmpty() || $movimentos->contains(fn ($m) => $m->tipo === TipoMovimentoPontos::ESTORNO)) {
            return;
        }

        $conta = $this->fidelidade->garantirConta($pedido->cliente_id);

        foreach ($movimentos as $movimento) {
            if ($movimento->tipo === TipoMovimentoPontos::RESGATE) {
                $this->fidelidade->creditar($conta, abs($movimento->pontos), TipoMovimentoPontos::ESTORNO, $pedido->id);
            }

            if ($movimento->tipo === TipoMovimentoPontos::ACUMULO) {
                // Se o cliente já gastou parte dos pontos, retira só o que ainda existe (o saldo nunca fica negativo).
                $retirar = min($movimento->pontos, $this->fidelidade->saldo($conta));
                if ($retirar > 0) {
                    $this->fidelidade->debitar($conta, $retirar, TipoMovimentoPontos::ESTORNO, $pedido->id);
                }
            }
        }
    }
}
