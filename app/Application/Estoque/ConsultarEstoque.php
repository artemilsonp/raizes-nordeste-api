<?php

namespace App\Application\Estoque;

use App\Domain\Contracts\CatalogoRepository;
use App\Domain\Contracts\EstoqueRepository;
use App\Domain\Enums\PerfilUsuario;
use App\Domain\Exceptions\SemPermissaoException;
use App\Domain\Exceptions\UnidadeNaoEncontradaException;
use App\Domain\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Caso de uso: consultar o saldo de estoque de uma unidade.
 * Gerente consulta qualquer unidade; Atendente apenas a sua própria.
 */
class ConsultarEstoque
{
    public function __construct(
        private readonly EstoqueRepository $estoques,
        private readonly CatalogoRepository $catalogo,
    ) {
    }

    public function executar(Usuario $usuario, ?int $unidadeId, int $pagina, int $limite, bool $apenasAbaixoDoMinimo): LengthAwarePaginator
    {
        if ($usuario->perfil === PerfilUsuario::ATENDENTE) {
            $propria = $usuario->unidade_id !== null ? (int) $usuario->unidade_id : null;
            $unidadeId ??= $propria;

            if ($unidadeId !== $propria) {
                throw new SemPermissaoException('Você só pode consultar o estoque da sua própria unidade.');
            }
        }

        $unidade = $unidadeId !== null ? $this->catalogo->unidadePorId($unidadeId) : null;
        if ($unidade === null) {
            throw new UnidadeNaoEncontradaException();
        }

        return $this->estoques->listarPorUnidade($unidade->id, $pagina, $limite, $apenasAbaixoDoMinimo);
    }
}
