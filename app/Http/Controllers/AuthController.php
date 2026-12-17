<?php

namespace App\Http\Controllers;

use App\Application\Auth\AutenticarUsuario;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login(LoginRequest $request, AutenticarUsuario $autenticar): JsonResponse
    {
        $resultado = $autenticar->executar($request->input('email'), $request->input('senha'));
        $usuario = $resultado['usuario'];

        // O token (Sanctum, tipo Bearer) vai no cabeçalho Authorization das próximas chamadas
        // e expira conforme RAIZES_TOKEN_MINUTOS (padrão: 12 horas). A senha nunca é devolvida.
        return response()->json([
            'accessToken' => $resultado['token'],
            'tokenType' => 'Bearer',
            'expiraEm' => $resultado['expiraEm'],
            'usuario' => [
                'id' => $usuario->id,
                'nome' => $usuario->nome,
                'perfil' => $usuario->perfil->value,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        // Logout: revoga apenas o token usado nesta requisição; tokens de outros dispositivos continuam válidos.
        $request->user()->currentAccessToken()->delete();

        return response()->json(null, 204);
    }
}
