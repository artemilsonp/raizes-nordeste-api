<?php

namespace App\Domain\Exceptions;

class ProdutoNaoEncontradoException extends RegraDeNegocioException
{
    public function __construct(string $mensagem = 'O produto informado não foi encontrado.')
    {
        parent::__construct('PRODUTO_NAO_ENCONTRADO', $mensagem, 404);
    }
}
