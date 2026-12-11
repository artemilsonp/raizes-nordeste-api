<?php

namespace App\Http\Controllers;

use App\Application\Usuarios\AnonimizarUsuario;
use App\Application\Usuarios\AtualizarConsentimento;
use App\Application\Usuarios\CadastrarUsuario;
use App\Http\Requests\CadastrarUsuarioRequest;
use App\Http\Requests\ConsentimentoRequest;
use App\Http\Resources\UsuarioResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    /** Rota pública: o token (se enviado) é lido para permitir que o Gerente crie outros perfis. */
    public function store(CadastrarUsuarioRequest $request, CadastrarUsuario $cadastrar): JsonResponse
    {
        $usuario = $cadastrar->executar($request->validated(), $request->user('sanctum'));

        return (new UsuarioResource($usuario))->response()->setStatusCode(201);
    }

    public function me(Request $request): UsuarioResource
    {
        return new UsuarioResource($request->user());
    }

    public function consentimento(ConsentimentoRequest $request, AtualizarConsentimento $atualizar): JsonResponse
    {
        $usuario = $atualizar->executar(
            $request->user(),
            $request->boolean('consentimentoFidelidade'),
            $request->input('versaoTermo'),
        );

        return response()->json([
            'consentimentoFidelidade' => (bool) $usuario->consentimento_fidelidade,
            'atualizadoEm' => $usuario->consentimento_em?->toIso8601String(),
        ]);
    }

    public function destroy(Request $request, AnonimizarUsuario $anonimizar): JsonResponse
    {
        $anonimizar->executar($request->user());

        return response()->json(null, 204);
    }
}
