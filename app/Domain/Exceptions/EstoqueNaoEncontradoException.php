<?php

namespace App\Domain\Exceptions;

class EstoqueNaoEncontradoException extends RegraDeNegocioException
{
    public function __construct(string $mensagem = 'Este produto não possui estoque cadastrado nesta unidade. Inclua-o no cardápio da unidade primeiro.')
    {
        parent::__construct('ESTOQUE_NAO_ENCONTRADO', $mensagem, 404);
    }
}
