<?php

namespace App\Application\Catalogo;

use App\Domain\Contracts\CatalogoRepository;
use App\Domain\Exceptions\UnidadeNaoEncontradaException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Caso de uso: cardápio vigente de uma unidade (cada unidade tem o seu). */
class ConsultarCardapio
{
    public function __construct(private readonly CatalogoRepository $catalogo)
    {
    }

    public function executar(int $unidadeId, int $pagina, int $limite, ?string $categoria): LengthAwarePaginator
    {
        $unidade = $this->catalogo->unidadePorId($unidadeId);

        if ($unidade === null || ! $unidade->ativa) {
            throw new UnidadeNaoEncontradaException();
        }

        return $this->catalogo->cardapioVigente($unidadeId, $pagina, $limite, $categoria, now());
    }
}
