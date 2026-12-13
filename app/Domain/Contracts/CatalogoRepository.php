<?php

namespace App\Domain\Contracts;

use App\Domain\Models\ItemCardapio;
use App\Domain\Models\Produto;
use App\Domain\Models\Unidade;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Acesso a unidades, produtos e cardápio por unidade (implementado na Infrastructure). */
interface CatalogoRepository
{
    public function unidadesAtivas(int $pagina, int $limite, ?string $regiao): LengthAwarePaginator;

    public function unidadePorId(int $id): ?Unidade;

    public function salvarUnidade(Unidade $unidade): Unidade;

    public function produtosAtivos(int $pagina, int $limite, ?string $categoria, ?bool $sazonal): LengthAwarePaginator;

    public function produtoPorId(int $id): ?Produto;

    public function salvarProduto(Produto $produto): Produto;

    /** Itens disponíveis, dentro da vigência na data informada, de produtos ativos. */
    public function cardapioVigente(int $unidadeId, int $pagina, int $limite, ?string $categoria, CarbonInterface $data): LengthAwarePaginator;

    public function itemCardapio(int $unidadeId, int $produtoId): ?ItemCardapio;

    public function salvarItemCardapio(ItemCardapio $item): ItemCardapio;

    /** Cria a linha de estoque (saldo zero) da unidade para o produto, se ainda não existir. */
    public function garantirEstoque(int $unidadeId, int $produtoId): void;
}
