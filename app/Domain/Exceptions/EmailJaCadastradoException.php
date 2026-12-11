<?php

namespace App\Domain\Exceptions;

class EmailJaCadastradoException extends RegraDeNegocioException
{
    public function __construct(string $mensagem = 'Já existe um usuário cadastrado com este e-mail.')
    {
        parent::__construct('EMAIL_JA_CADASTRADO', $mensagem, 409);
    }
}
