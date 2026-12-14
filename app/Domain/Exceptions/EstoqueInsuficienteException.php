<?php

namespace App\Domain\Exceptions;

class EstoqueInsuficienteException extends RegraDeNegocioException
{
    public function __construct(int $produtoId, int $unidadeId, int $saldo, int $indice = 0)
    {
        parent::__construct(
            'ESTOQUE_INSUFICIENTE',
            "Estoque insuficiente para o produto {$produtoId} na unidade {$unidadeId}.",
            409,
            [['campo' => "itens.{$indice}.quantidade", 'mensagem' => "Saldo disponível: {$saldo}"]],
        );
    }
}
