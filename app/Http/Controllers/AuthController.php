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
        $request->user()->currentAccessToken()->delete();

        return response()->json(null, 204);
    }
}
