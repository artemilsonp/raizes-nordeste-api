<?php

namespace App\Domain\Exceptions;

class ClienteNaoEncontradoException extends RegraDeNegocioException
{
    public function __construct()
    {
        parent::__construct('CLIENTE_NAO_ENCONTRADO', 'O cliente informado não foi encontrado.', 404);
    }
}
