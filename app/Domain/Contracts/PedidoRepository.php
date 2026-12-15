<?php

namespace App\Domain\Contracts;

use App\Domain\Enums\StatusPedido;
use App\Domain\Models\Pagamento;
use App\Domain\Models\Pedido;
use App\Domain\Pagamento\ResultadoPagamento;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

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

    /**
     * Lista pedidos do mais recente para o mais antigo.
     *
     * @param array{clienteId?: int|null, unidadeId?: int|null, canalPedido?: string|null, status?: string|null} $filtros
     */
    public function listar(array $filtros, int $pagina, int $limite): LengthAwarePaginator;

    public function salvar(Pedido $pedido): void;

    /**
     * Troca o status só se o pedido ainda estiver no status esperado (UPDATE condicional atômico).
     * Devolve false quando outra requisição já mudou o pedido; evita, por exemplo, estornar o estoque duas vezes.
     */
    public function mudarStatusSe(Pedido $pedido, StatusPedido $de, StatusPedido $para): bool;

    public function registrarPagamento(Pedido $pedido, ResultadoPagamento $resultado, string $chaveIdempotencia): Pagamento;

    public function contarPagamentos(Pedido $pedido): int;
}
