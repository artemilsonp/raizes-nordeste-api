<?php

namespace App\Domain\Exceptions;

class UnidadeNaoEncontradaException extends RegraDeNegocioException
{
    public function __construct(string $mensagem = 'A unidade informada não foi encontrada.')
    {
        parent::__construct('UNIDADE_NAO_ENCONTRADA', $mensagem, 404);
    }
}
