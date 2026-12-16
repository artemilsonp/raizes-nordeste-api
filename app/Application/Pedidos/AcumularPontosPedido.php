<?php

namespace App\Application\Pedidos;

use App\Domain\Contracts\FidelidadeRepository;
use App\Domain\Enums\TipoMovimentoPontos;
use App\Domain\Models\Pedido;

/**
 * Acumula pontos quando o pagamento é aprovado: 1 ponto por real efetivamente pago (parte inteira).
 * RN07: só acumula quem deu consentimento para o programa de fidelidade.
 */
class AcumularPontosPedido
{
    public function __construct(private readonly FidelidadeRepository $fidelidade)
    {
    }

    public function executar(Pedido $pedido): void
    {
        if ($pedido->cliente_id === null) {
            return;
        }

        $cliente = $pedido->cliente;
        if ($cliente === null || ! $cliente->consentimento_fidelidade || $cliente->estaAnonimizado()) {
            return;
        }

        // Um pedido só gera pontos uma vez, mesmo que o pagamento seja refeito.
        $jaAcumulou = $this->fidelidade->movimentosDoPedido($pedido->id)
            ->contains(fn ($m) => $m->tipo === TipoMovimentoPontos::ACUMULO);
        if ($jaAcumulou) {
            return;
        }

        $pontos = (int) floor(round((float) $pedido->total, 2) * (int) config('raizes.fidelidade.pontos_por_real') + 1e-9);
        if ($pontos <= 0) {
            return;
        }

        $conta = $this->fidelidade->garantirConta($cliente->id);
        $this->fidelidade->creditar($conta, $pontos, TipoMovimentoPontos::ACUMULO, $pedido->id);
    }
}
