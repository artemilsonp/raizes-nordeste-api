<?php

namespace App\Domain\Exceptions;

class SemPermissaoException extends RegraDeNegocioException
{
    public function __construct(string $mensagem = 'Você não tem permissão para realizar esta operação.')
    {
        parent::__construct('SEM_PERMISSAO', $mensagem, 403);
    }
}
