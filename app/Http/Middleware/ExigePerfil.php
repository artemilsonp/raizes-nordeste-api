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

        // Sem usuário autenticado: 401. Este middleware deve rodar depois de auth:sanctum.
        if ($usuario === null) {
            throw new AuthenticationException();
        }

        // Converte os nomes informados na rota (ex.: 'GERENTE,ATENDENTE') nos perfis válidos do sistema.
        $permitidos = array_map(fn (string $p) => PerfilUsuario::from($p), $perfis);

        // Controle de acesso por perfil: perfil fora da lista resulta em 403 SEM_PERMISSAO.
        if (! $usuario->temPerfil(...$permitidos)) {
            throw new SemPermissaoException();
        }

        return $next($request);
    }
}
