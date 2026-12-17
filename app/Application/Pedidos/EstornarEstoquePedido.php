<?php

namespace App\Application\Pedidos;

use App\Domain\Contracts\EstoqueRepository;
use App\Domain\Enums\TipoMovimentoEstoque;
use App\Domain\Models\Pedido;

/** Devolve ao estoque da unidade os itens de um pedido que não será entregue. */
class EstornarEstoquePedido
{
    public function __construct(private readonly EstoqueRepository $estoques)
    {
    }

    public function executar(Pedido $pedido, ?int $usuarioId, string $motivo): void
    {
        $pedido->loadMissing('itens');

        foreach ($pedido->itens as $item) {
            $estoque = $this->estoques->porUnidadeProduto($pedido->unidade_id, $item->produto_id);

            // Sem registro de estoque para o item nesta unidade: não há o que devolver.
            if ($estoque === null) {
                continue;
            }

            // Devolve a quantidade reservada e registra o movimento ESTORNO ligado ao pedido (rastreabilidade).
            $this->estoques->somar($estoque->id, $item->quantidade);
            $this->estoques->registrarMovimento(
                $estoque->id,
                TipoMovimentoEstoque::ESTORNO,
                $item->quantidade,
                $motivo,
                $usuarioId,
                $pedido->id,
            );
        }
    }
}
