<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Contracts\EstoqueRepository;
use App\Domain\Enums\TipoMovimentoEstoque;
use App\Domain\Models\Estoque;
use App\Domain\Models\MovimentoEstoque;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentEstoqueRepository implements EstoqueRepository
{
    public function porUnidadeProduto(int $unidadeId, int $produtoId): ?Estoque
    {
        return Estoque::where('unidade_id', $unidadeId)->where('produto_id', $produtoId)->first();
    }

    public function listarPorUnidade(int $unidadeId, int $pagina, int $limite, bool $apenasAbaixoDoMinimo): LengthAwarePaginator
    {
        return Estoque::query()
            ->select('estoques.*')
            ->join('produtos', 'produtos.id', '=', 'estoques.produto_id')
            ->where('estoques.unidade_id', $unidadeId)
            ->where('produtos.ativo', true)
            // Filtro de reposição: só os itens com saldo igual ou abaixo do estoque mínimo.
            ->when($apenasAbaixoDoMinimo, fn ($q) => $q->whereColumn('estoques.quantidade', '<=', 'estoques.estoque_minimo'))
            ->with('produto')
            ->orderBy('produtos.nome')
            ->paginate($limite, ['*'], 'page', $pagina);
    }

    public function somar(int $estoqueId, int $quantidade): void
    {
        // Devolve unidades ao estoque (entrada manual, cancelamento ou pagamento recusado).
        Estoque::where('id', $estoqueId)->increment('quantidade', $quantidade);
    }

    public function baixar(int $estoqueId, int $quantidade): bool
    {
        // RN04: baixa atômica. O UPDATE só acontece se houver saldo suficiente (quantidade >= n).
        // Se duas vendas disputarem o último item, apenas uma altera a linha: o estoque nunca fica negativo,
        // sem precisar de bloqueio (lock) explícito. O retorno indica se a baixa foi feita.
        // UPDATE estoques SET quantidade = quantidade - n WHERE id = ? AND quantidade >= n
        $linhas = Estoque::where('id', $estoqueId)
            ->where('quantidade', '>=', $quantidade)
            ->decrement('quantidade', $quantidade);

        return $linhas === 1;
    }

    public function definirSaldo(int $estoqueId, int $saldo): void
    {
        // AJUSTE: o saldo contado fisicamente substitui o saldo do sistema (o motivo é obrigatório e fica no movimento).
        Estoque::where('id', $estoqueId)->update(['quantidade' => $saldo]);
    }

    public function saldo(int $estoqueId): int
    {
        return (int) Estoque::where('id', $estoqueId)->value('quantidade');
    }

    public function registrarMovimento(
        int $estoqueId,
        TipoMovimentoEstoque $tipo,
        int $quantidade,
        ?string $motivo,
        ?int $usuarioId,
        ?int $pedidoId = null,
    ): MovimentoEstoque {
        return MovimentoEstoque::create([
            'estoque_id' => $estoqueId,
            'tipo' => $tipo,
            'quantidade' => $quantidade,
            'motivo' => $motivo,
            'usuario_id' => $usuarioId,
            'pedido_id' => $pedidoId,
        ]);
    }
}
