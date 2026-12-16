<?php

namespace App\Domain\Exceptions;

class SaldoPontosInsuficienteException extends RegraDeNegocioException
{
    public function __construct(int $saldo)
    {
        parent::__construct(
            'SALDO_PONTOS_INSUFICIENTE',
            'Saldo de pontos insuficiente para o resgate.',
            409,
            [['campo' => 'resgatarPontos', 'mensagem' => "Saldo disponível: {$saldo} pontos"]],
        );
    }
}
