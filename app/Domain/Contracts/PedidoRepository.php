<?php

namespace App\Domain\Contracts;

use App\Domain\Models\Pagamento;
use App\Domain\Models\Pedido;
use App\Domain\Pagamento\ResultadoPagamento;

/** Persistência de pedidos, itens e tentativas de pagamento (implementada na Infrastructure). */
interface PedidoRepository
{
    public function porChave(string $chaveIdempotencia): ?Pedido;

    public function porId(int $id): ?Pedido;

    /**
     * @param array<string, mixed> $dados
     * @param array<int, array{produto_id: int, quantidade: int, preco_unitario: float, subtotal: float}> $itens
     */
    public function criar(array $dados, array $itens): Pedido;

    public function salvar(Pedido $pedido): void;

    public function registrarPagamento(Pedido $pedido, ResultadoPagamento $resultado, string $chaveIdempotencia): Pagamento;

    public function contarPagamentos(Pedido $pedido): int;
}
