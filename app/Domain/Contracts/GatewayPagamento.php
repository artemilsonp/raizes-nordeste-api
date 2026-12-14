<?php

namespace App\Domain\Contracts;

use App\Domain\Pagamento\ResultadoPagamento;

/**
 * Porta para o meio de pagamento (RN05: o pagamento é desacoplado do pedido).
 * Hoje há apenas a implementação simulada; um gateway real entraria aqui sem alterar o domínio.
 */
interface GatewayPagamento
{
    /** @param string|null $simulacao APROVADO, RECUSADO ou TIMEOUT (apenas no gateway simulado) */
    public function solicitar(float $valor, string $referencia, ?string $simulacao = null): ResultadoPagamento;
}
