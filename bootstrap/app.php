<?php

use App\Http\Erros\TratadorDeExcecoes;
use App\Http\Middleware\ExigePerfil;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // API sem tela de login: visitante nunca é redirecionado (sempre 401 em JSON).
        $middleware->redirectGuestsTo(fn () => null);

        $middleware->alias([
            'perfil' => ExigePerfil::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        TratadorDeExcecoes::registrar($exceptions);
    })->create();
