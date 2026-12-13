<?php

namespace App\Application\Catalogo;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\CatalogoRepository;
use App\Domain\Exceptions\ProdutoNaoEncontradoException;
use App\Domain\Models\Produto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Casos de uso: consultar, cadastrar, atualizar e desativar produtos (exclusão lógica). */
class GerenciarProdutos
{
    public function __construct(
        private readonly CatalogoRepository $catalogo,
        private readonly AuditoriaRegistrador $auditoria,
    ) {
    }

    public function listar(int $pagina, int $limite, ?string $categoria, ?bool $sazonal): LengthAwarePaginator
    {
        return $this->catalogo->produtosAtivos($pagina, $limite, $categoria, $sazonal);
    }

    /** Consulta pública: produto desativado não é exibido. */
    public function buscarAtivo(int $id): Produto
    {
        $produto = $this->catalogo->produtoPorId($id);

        if ($produto === null || ! $produto->ativo) {
            throw new ProdutoNaoEncontradoException();
        }

        return $produto;
    }

    /** @param array<string, mixed> $dados */
    public function criar(array $dados): Produto
    {
        $produto = new Produto([
            'nome' => $dados['nome'],
            'descricao' => $dados['descricao'] ?? null,
            'categoria' => $dados['categoria'],
            'preco_base' => $dados['precoBase'],
            'sazonal' => $dados['sazonal'] ?? false,
            'ativo' => true,
        ]);

        $this->catalogo->salvarProduto($produto);
        $this->auditoria->registrar('produto.criado', 'produtos', $produto->id, null, $this->instantaneo($produto));

        return $produto;
    }

    /** @param array<string, mixed> $dados */
    public function atualizar(int $id, array $dados): Produto
    {
        $produto = $this->catalogo->produtoPorId($id) ?? throw new ProdutoNaoEncontradoException();
        $antes = $this->instantaneo($produto);

        foreach (['nome', 'descricao', 'categoria', 'sazonal', 'ativo'] as $campo) {
            if (array_key_exists($campo, $dados)) {
                $produto->{$campo} = $dados[$campo];
            }
        }
        if (array_key_exists('precoBase', $dados)) {
            $produto->preco_base = $dados['precoBase'];
        }

        if ($produto->isDirty()) {
            $this->catalogo->salvarProduto($produto);
            $this->auditoria->registrar('produto.atualizado', 'produtos', $produto->id, $antes, $this->instantaneo($produto));
        }

        return $produto;
    }

    /** Exclusão lógica: pedidos antigos continuam referenciando o produto. */
    public function desativar(int $id): void
    {
        $produto = $this->catalogo->produtoPorId($id) ?? throw new ProdutoNaoEncontradoException();

        if ($produto->ativo) {
            $antes = $this->instantaneo($produto);
            $produto->ativo = false;
            $this->catalogo->salvarProduto($produto);
            $this->auditoria->registrar('produto.desativado', 'produtos', $produto->id, $antes, $this->instantaneo($produto));
        }
    }

    /** @return array<string, mixed> */
    private function instantaneo(Produto $p): array
    {
        return [
            'nome' => $p->nome,
            'categoria' => $p->categoria,
            'precoBase' => (float) $p->preco_base,
            'sazonal' => (bool) $p->sazonal,
            'ativo' => (bool) $p->ativo,
        ];
    }
}
