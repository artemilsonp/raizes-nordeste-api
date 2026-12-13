<?php

namespace App\Http\Controllers;

use App\Application\Catalogo\ConsultarCardapio;
use App\Application\Catalogo\DefinirItemCardapio;
use App\Application\Catalogo\GerenciarUnidades;
use App\Http\Requests\ItemCardapioRequest;
use App\Http\Requests\ListagemRequest;
use App\Http\Requests\UnidadeRequest;
use App\Http\Resources\ItemCardapioResource;
use App\Http\Resources\UnidadeResource;
use App\Http\Support\RespostaPaginada;
use Illuminate\Http\JsonResponse;

class UnidadeController extends Controller
{
    public function index(ListagemRequest $request, GerenciarUnidades $unidades): JsonResponse
    {
        $lista = $unidades->listar($request->pagina(), $request->limite(), $request->query('regiao'));

        return RespostaPaginada::de($lista, UnidadeResource::class);
    }

    public function store(UnidadeRequest $request, GerenciarUnidades $unidades): JsonResponse
    {
        $unidade = $unidades->criar($request->validated());

        return (new UnidadeResource($unidade))->response()->setStatusCode(201);
    }

    public function update(int $id, UnidadeRequest $request, GerenciarUnidades $unidades): UnidadeResource
    {
        return new UnidadeResource($unidades->atualizar($id, $request->validated()));
    }

    public function cardapio(int $id, ListagemRequest $request, ConsultarCardapio $consulta): JsonResponse
    {
        $lista = $consulta->executar($id, $request->pagina(), $request->limite(), $request->query('categoria'));

        return RespostaPaginada::de($lista, ItemCardapioResource::class);
    }

    public function definirItem(int $id, int $produtoId, ItemCardapioRequest $request, DefinirItemCardapio $definir): JsonResponse
    {
        $resultado = $definir->executar($id, $produtoId, $request->validated());

        return (new ItemCardapioResource($resultado['item']))
            ->response()
            ->setStatusCode($resultado['criado'] ? 201 : 200);
    }
}
