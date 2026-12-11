<?php

namespace App\Domain\Exceptions;

class CredenciaisInvalidasException extends RegraDeNegocioException
{
    public function __construct(string $mensagem = 'E-mail ou senha inválidos.')
    {
        parent::__construct('CREDENCIAIS_INVALIDAS', $mensagem, 401);
    }
}
