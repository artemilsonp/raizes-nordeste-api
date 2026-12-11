<?php

namespace App\Domain\Exceptions;

use App\Domain\Enums\StatusPedido;

class TransicaoInvalidaException extends RegraDeNegocioException
{
    public function __construct(StatusPedido $de, StatusPedido $para)
    {
        parent::__construct(
            'TRANSICAO_INVALIDA',
            "Não é possível mudar o pedido de {$de->value} para {$para->value}.",
            409,
        );
    }
}
