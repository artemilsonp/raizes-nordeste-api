<?php

namespace App\Domain\Exceptions;

class PedidoNaoEncontradoException extends RegraDeNegocioException
{
    public function __construct(string $mensagem = 'O pedido informado não foi encontrado.')
    {
        parent::__construct('PEDIDO_NAO_ENCONTRADO', $mensagem, 404);
    }
}
