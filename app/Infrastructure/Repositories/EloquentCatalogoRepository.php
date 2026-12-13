<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Contracts\CatalogoRepository;
use App\Domain\Models\Estoque;
use App\Domain\Models\ItemCardapio;
use App\Domain\Models\Produto;
use App\Domain\Models\Unidade;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentCatalogoRepository implements CatalogoRepository
{
    public function unidadesAtivas(int $pagina, int $limite, ?string $regiao): LengthAwarePaginator
    {
        return Unidade::query()
            ->where('ativa', true)
            ->when($regiao !== null, fn ($q) => $q->where('regiao', $regiao))
            ->orderBy('nome')
            ->paginate($limite, ['*'], 'page', $pagina);
    }

    public function unidadePorId(int $id): ?Unidade
    {
        return Unidade::find($id);
    }

    public function salvarUnidade(Unidade $unidade): Unidade
    {
        $unidade->save();

        return $unidade;
    }

    public function produtosAtivos(int $pagina, int $limite, ?string $categoria, ?bool $sazonal): LengthAwarePaginator
    {
        return Produto::query()
            ->where('ativo', true)
            ->when($categoria !== null, fn ($q) => $q->where('categoria', $categoria))
            ->when($sazonal !== null, fn ($q) => $q->where('sazonal', $sazonal))
            ->orderBy('categoria')
            ->orderBy('nome')
            ->paginate($limite, ['*'], 'page', $pagina);
    }

    public function produtoPorId(int $id): ?Produto
    {
        return Produto::find($id);
    }

    public function salvarProduto(Produto $produto): Produto
    {
        $produto->save();

        return $produto;
    }

    public function cardapioVigente(int $unidadeId, int $pagina, int $limite, ?string $categoria, CarbonInterface $data): LengthAwarePaginator
    {
        $dia = $data->toDateString();

        return ItemCardapio::query()
            ->select('itens_cardapio.*')
            ->join('produtos', 'produtos.id', '=', 'itens_cardapio.produto_id')
            ->where('itens_cardapio.unidade_id', $unidadeId)
            ->where('itens_cardapio.disponivel', true)
            ->where('produtos.ativo', true)
            ->when($categoria !== null, fn ($q) => $q->where('produtos.categoria', $categoria))
            ->where(function ($q) use ($dia) {
                $q->whereNull('itens_cardapio.vigente_de')
                    ->orWhereDate('itens_cardapio.vigente_de', '<=', $dia);
            })
            ->where(function ($q) use ($dia) {
                $q->whereNull('itens_cardapio.vigente_ate')
                    ->orWhereDate('itens_cardapio.vigente_ate', '>=', $dia);
            })
            ->with('produto')
            ->orderBy('produtos.categoria')
            ->orderBy('produtos.nome')
            ->paginate($limite, ['*'], 'page', $pagina);
    }

    public function itemCardapio(int $unidadeId, int $produtoId): ?ItemCardapio
    {
        return ItemCardapio::where('unidade_id', $unidadeId)->where('produto_id', $produtoId)->first();
    }

    public function salvarItemCardapio(ItemCardapio $item): ItemCardapio
    {
        $item->save();

        return $item;
    }

    public function garantirEstoque(int $unidadeId, int $produtoId): void
    {
        Estoque::firstOrCreate(
            ['unidade_id' => $unidadeId, 'produto_id' => $produtoId],
            ['quantidade' => 0, 'estoque_minimo' => 0],
        );
    }
}
