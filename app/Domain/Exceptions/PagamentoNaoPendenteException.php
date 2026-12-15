<?php

namespace App\Domain\Exceptions;

use App\Domain\Enums\StatusPedido;

class PagamentoNaoPendenteException extends RegraDeNegocioException
{
    public function __construct(StatusPedido $status)
    {
        parent::__construct(
            'PAGAMENTO_NAO_PENDENTE',
            "Nova tentativa de pagamento só é possível para pedido com pagamento pendente; o pedido está {$status->value}.",
            409,
        );
    }
}
