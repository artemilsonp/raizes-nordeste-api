<?php

namespace App\Domain\Contracts;

use App\Domain\Enums\TipoMovimentoEstoque;
use App\Domain\Models\Estoque;
use App\Domain\Models\MovimentoEstoque;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Acesso ao estoque por unidade e ao histórico de movimentos (implementado na Infrastructure). */
interface EstoqueRepository
{
    public function porUnidadeProduto(int $unidadeId, int $produtoId): ?Estoque;

    public function listarPorUnidade(int $unidadeId, int $pagina, int $limite, bool $apenasAbaixoDoMinimo): LengthAwarePaginator;

    /** Soma ao saldo em uma única instrução UPDATE. */
    public function somar(int $estoqueId, int $quantidade): void;

    /**
     * Baixa condicional e atômica: só desconta se o saldo cobrir a quantidade.
     * Retorna false (sem alterar nada) quando o saldo é insuficiente.
     */
    public function baixar(int $estoqueId, int $quantidade): bool;

    public function definirSaldo(int $estoqueId, int $saldo): void;

    public function saldo(int $estoqueId): int;

    public function registrarMovimento(
        int $estoqueId,
        TipoMovimentoEstoque $tipo,
        int $quantidade,
        ?string $motivo,
        ?int $usuarioId,
        ?int $pedidoId = null,
    ): MovimentoEstoque;
}
