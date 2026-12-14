<?php

namespace App\Domain\Exceptions;

class SaldoInsuficienteException extends RegraDeNegocioException
{
    public function __construct(string $mensagem = 'Saldo de estoque insuficiente para a saída solicitada.')
    {
        parent::__construct('SALDO_INSUFICIENTE', $mensagem, 409);
    }
}
