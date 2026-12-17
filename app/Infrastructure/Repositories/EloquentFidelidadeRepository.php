<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Contracts\FidelidadeRepository;
use App\Domain\Enums\TipoMovimentoPontos;
use App\Domain\Models\ContaFidelidade;
use App\Domain\Models\MovimentoPontos;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentFidelidadeRepository implements FidelidadeRepository
{
    public function garantirConta(int $usuarioId): ContaFidelidade
    {
        return ContaFidelidade::firstOrCreate(['usuario_id' => $usuarioId], ['saldo_pontos' => 0]);
    }

    public function saldo(ContaFidelidade $conta): int
    {
        return (int) ContaFidelidade::where('id', $conta->id)->value('saldo_pontos');
    }

    public function creditar(ContaFidelidade $conta, int $pontos, TipoMovimentoPontos $tipo, ?int $pedidoId = null): int
    {
        // Soma os pontos direto no banco (saldo = saldo + n), sem ler antes, e grava o movimento com o saldo resultante
        // para o histórico ser auditável.
        ContaFidelidade::where('id', $conta->id)->update([
            'saldo_pontos' => DB::raw('saldo_pontos + ' . $pontos),
            'atualizado_em' => now(),
        ]);

        $saldo = $this->saldo($conta);
        $this->registrar($conta, $tipo, $pontos, $saldo, $pedidoId);

        return $saldo;
    }

    public function debitar(ContaFidelidade $conta, int $pontos, TipoMovimentoPontos $tipo, ?int $pedidoId = null): ?int
    {
        // RN07: débito condicional e atômico. Só desconta se o saldo cobrir os pontos; se não cobrir, nenhuma linha é alterada
        // e o retorno é null (saldo insuficiente), sem risco de saldo negativo mesmo com requisições simultâneas.
        $linhas = ContaFidelidade::where('id', $conta->id)
            ->where('saldo_pontos', '>=', $pontos)
            ->update([
                'saldo_pontos' => DB::raw('saldo_pontos - ' . $pontos),
                'atualizado_em' => now(),
            ]);

        if ($linhas === 0) {
            return null;
        }

        $saldo = $this->saldo($conta);
        $this->registrar($conta, $tipo, -$pontos, $saldo, $pedidoId);

        return $saldo;
    }

    public function movimentosDoPedido(int $pedidoId): Collection
    {
        return MovimentoPontos::where('pedido_id', $pedidoId)->orderBy('id')->get();
    }

    public function historico(ContaFidelidade $conta, int $pagina, int $limite): LengthAwarePaginator
    {
        return MovimentoPontos::where('conta_id', $conta->id)
            ->orderByDesc('id')
            ->paginate($limite, ['*'], 'page', $pagina);
    }

    private function registrar(ContaFidelidade $conta, TipoMovimentoPontos $tipo, int $pontos, int $saldoApos, ?int $pedidoId): void
    {
        // Movimento com sinal: positivo = crédito (acúmulo/estorno), negativo = débito (resgate); guarda o saldo após a operação.
        MovimentoPontos::create([
            'conta_id' => $conta->id,
            'pedido_id' => $pedidoId,
            'tipo' => $tipo,
            'pontos' => $pontos,
            'saldo_apos' => $saldoApos,
        ]);
    }
}
