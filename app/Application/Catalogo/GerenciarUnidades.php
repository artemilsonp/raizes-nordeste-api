<?php

namespace App\Application\Catalogo;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\CatalogoRepository;
use App\Domain\Exceptions\UnidadeNaoEncontradaException;
use App\Domain\Models\Unidade;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

/** Casos de uso: listar, cadastrar e atualizar unidades da rede. */
class GerenciarUnidades
{
    private const CAMPOS = ['nome', 'cidade', 'uf', 'regiao', 'formato', 'ativa'];

    public function __construct(
        private readonly CatalogoRepository $catalogo,
        private readonly AuditoriaRegistrador $auditoria,
    ) {
    }

    public function listar(int $pagina, int $limite, ?string $regiao): LengthAwarePaginator
    {
        return $this->catalogo->unidadesAtivas($pagina, $limite, $regiao);
    }

    /** @param array<string, mixed> $dados */
    public function criar(array $dados): Unidade
    {
        $unidade = new Unidade(Arr::only($dados, self::CAMPOS));
        $unidade->ativa = $dados['ativa'] ?? true;

        $this->catalogo->salvarUnidade($unidade);
        $this->auditoria->registrar('unidade.criada', 'unidades', $unidade->id, null, $this->instantaneo($unidade));

        return $unidade;
    }

    /** @param array<string, mixed> $dados */
    public function atualizar(int $id, array $dados): Unidade
    {
        $unidade = $this->catalogo->unidadePorId($id) ?? throw new UnidadeNaoEncontradaException();

        $antes = $this->instantaneo($unidade);
        $unidade->fill(Arr::only($dados, self::CAMPOS));

        if ($unidade->isDirty()) {
            $this->catalogo->salvarUnidade($unidade);
            $this->auditoria->registrar('unidade.atualizada', 'unidades', $unidade->id, $antes, $this->instantaneo($unidade));
        }

        return $unidade;
    }

    /** @return array<string, mixed> */
    private function instantaneo(Unidade $u): array
    {
        return [
            'nome' => $u->nome,
            'cidade' => $u->cidade,
            'uf' => $u->uf,
            'regiao' => $u->regiao,
            'formato' => $u->formato->value,
            'ativa' => (bool) $u->ativa,
        ];
    }
}
