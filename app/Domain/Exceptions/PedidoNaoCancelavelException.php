<?php

namespace App\Domain\Exceptions;

use App\Domain\Enums\StatusPedido;

class PedidoNaoCancelavelException extends RegraDeNegocioException
{
    public function __construct(StatusPedido $status)
    {
        parent::__construct(
            'PEDIDO_NAO_CANCELAVEL',
            "O pedido está {$status->value} e não pode mais ser cancelado.",
            409,
        );
    }
}
