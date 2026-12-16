<?php

namespace App\Domain\Contracts;

use App\Domain\Enums\TipoMovimentoPontos;
use App\Domain\Models\ContaFidelidade;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/** Persistência da conta de pontos e do histórico de movimentos (implementada na Infrastructure). */
interface FidelidadeRepository
{
    public function garantirConta(int $usuarioId): ContaFidelidade;

    public function saldo(ContaFidelidade $conta): int;

    /** Soma pontos à conta e registra o movimento. Devolve o saldo após o crédito. */
    public function creditar(ContaFidelidade $conta, int $pontos, TipoMovimentoPontos $tipo, ?int $pedidoId = null): int;

    /**
     * Subtrai pontos só se houver saldo (UPDATE condicional atômico) e registra o movimento.
     * Devolve o saldo após o débito, ou null quando o saldo não cobre o valor.
     */
    public function debitar(ContaFidelidade $conta, int $pontos, TipoMovimentoPontos $tipo, ?int $pedidoId = null): ?int;

    /** @return Collection<int, \App\Domain\Models\MovimentoPontos> */
    public function movimentosDoPedido(int $pedidoId): Collection;

    public function historico(ContaFidelidade $conta, int $pagina, int $limite): LengthAwarePaginator;
}
