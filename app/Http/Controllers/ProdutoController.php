<?php

namespace App\Http\Controllers;

use App\Application\Catalogo\GerenciarProdutos;
use App\Http\Requests\ListagemRequest;
use App\Http\Requests\ProdutoRequest;
use App\Http\Resources\ProdutoResource;
use App\Http\Support\RespostaPaginada;
use Illuminate\Http\JsonResponse;

class ProdutoController extends Controller
{
    public function index(ListagemRequest $request, GerenciarProdutos $produtos): JsonResponse
    {
        $lista = $produtos->listar($request->pagina(), $request->limite(), $request->query('categoria'), $request->sazonal());

        return RespostaPaginada::de($lista, ProdutoResource::class);
    }

    public function show(int $id, GerenciarProdutos $produtos): ProdutoResource
    {
        return new ProdutoResource($produtos->buscarAtivo($id));
    }

    public function store(ProdutoRequest $request, GerenciarProdutos $produtos): JsonResponse
    {
        return (new ProdutoResource($produtos->criar($request->validated())))->response()->setStatusCode(201);
    }

    public function update(int $id, ProdutoRequest $request, GerenciarProdutos $produtos): ProdutoResource
    {
        return new ProdutoResource($produtos->atualizar($id, $request->validated()));
    }

    public function destroy(int $id, GerenciarProdutos $produtos): JsonResponse
    {
        $produtos->desativar($id);

        return response()->json(null, 204);
    }
}
