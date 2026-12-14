<?php

namespace App\Domain\Exceptions;

/** Filtro ou paginação inválidos em uma listagem de pedidos (E05). */
class FiltroInvalidoException extends RegraDeNegocioException
{
    /** @param array<int, array{campo: string, mensagem: string}> $detalhes */
    public function __construct(array $detalhes)
    {
        parent::__construct('FILTRO_INVALIDO', 'Os filtros informados são inválidos.', 422, $detalhes);
    }
}
