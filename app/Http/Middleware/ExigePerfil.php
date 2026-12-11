<?php

namespace App\Http\Middleware;

use App\Domain\Enums\PerfilUsuario;
use App\Domain\Exceptions\SemPermissaoException;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uso: ->middleware('perfil:GERENTE,ATENDENTE'). Deve vir depois de auth:sanctum. */
class ExigePerfil
{
    public function handle(Request $request, Closure $next, string ...$perfis): Response
    {
        $usuario = $request->user();

        if ($usuario === null) {
            throw new AuthenticationException();
        }

        $permitidos = array_map(fn (string $p) => PerfilUsuario::from($p), $perfis);

        if (! $usuario->temPerfil(...$permitidos)) {
            throw new SemPermissaoException();
        }

        return $next($request);
    }
}
