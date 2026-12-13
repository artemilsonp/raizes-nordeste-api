<?php

namespace App\Application\Catalogo;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\CatalogoRepository;
use App\Domain\Exceptions\ProdutoNaoEncontradoException;
use App\Domain\Exceptions\UnidadeNaoEncontradaException;
use App\Domain\Models\ItemCardapio;
use Illuminate\Support\Facades\DB;

/**
 * Caso de uso: definir preço, disponibilidade e vigência de um produto no cardápio de uma unidade.
 * Também garante a linha de estoque da unidade para o produto (saldo inicial zero).
 */
class DefinirItemCardapio
{
    public function __construct(
        private readonly CatalogoRepository $catalogo,
        private readonly AuditoriaRegistrador $auditoria,
    ) {
    }

    /**
     * @param array<string, mixed> $dados
     * @return array{item: ItemCardapio, criado: bool}
     */
    public function executar(int $unidadeId, int $produtoId, array $dados): array
    {
        $this->catalogo->unidadePorId($unidadeId) ?? throw new UnidadeNaoEncontradaException();

        $produto = $this->catalogo->produtoPorId($produtoId);
        if ($produto === null || ! $produto->ativo) {
            throw new ProdutoNaoEncontradoException();
        }

        return DB::transaction(function () use ($unidadeId, $produtoId, $dados) {
            $item = $this->catalogo->itemCardapio($unidadeId, $produtoId);
            $criado = $item === null;
            $antes = $criado ? null : $this->instantaneo($item);

            $item ??= new ItemCardapio(['unidade_id' => $unidadeId, 'produto_id' => $produtoId]);
            $item->preco_unidade = $dados['precoUnidade'];

            if (array_key_exists('disponivel', $dados)) {
                $item->disponivel = (bool) $dados['disponivel'];
            } elseif ($criado) {
                $item->disponivel = true;
            }
            if (array_key_exists('vigenteDe', $dados)) {
                $item->vigente_de = $dados['vigenteDe'];
            }
            if (array_key_exists('vigenteAte', $dados)) {
                $item->vigente_ate = $dados['vigenteAte'];
            }

            $this->catalogo->salvarItemCardapio($item);
            $this->catalogo->garantirEstoque($unidadeId, $produtoId);

            $this->auditoria->registrar(
                'cardapio.item_atualizado',
                'itens_cardapio',
                $item->id,
                $antes,
                $this->instantaneo($item),
            );

            return ['item' => $item->load('produto'), 'criado' => $criado];
        });
    }

    /** @return array<string, mixed> */
    private function instantaneo(ItemCardapio $i): array
    {
        return [
            'unidadeId' => $i->unidade_id,
            'produtoId' => $i->produto_id,
            'precoUnidade' => (float) $i->preco_unidade,
            'disponivel' => (bool) $i->disponivel,
            'vigenteDe' => $i->vigente_de?->toDateString(),
            'vigenteAte' => $i->vigente_ate?->toDateString(),
        ];
    }
}
