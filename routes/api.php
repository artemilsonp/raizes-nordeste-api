<?php

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EstoqueController;
use App\Http\Controllers\FidelidadeController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\ProdutoController;
use App\Http\Controllers\SaudeController;
use App\Http\Controllers\UnidadeController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Raízes do Nordeste - v1  (prefixo final: /api/v1)
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function () {
    // Públicas
    Route::get('/health', SaudeController::class);
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/usuarios', [UsuarioController::class, 'store']);

    // Catálogo (consulta pública)
    Route::get('/unidades', [UnidadeController::class, 'index']);
    Route::get('/unidades/{id}/cardapio', [UnidadeController::class, 'cardapio'])->whereNumber('id');
    Route::get('/produtos', [ProdutoController::class, 'index']);
    Route::get('/produtos/{id}', [ProdutoController::class, 'show'])->whereNumber('id');

    // Autenticadas (Bearer token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/usuarios/me', [UsuarioController::class, 'me']);

        Route::middleware('perfil:CLIENTE')->group(function () {
            Route::patch('/usuarios/me/consentimento', [UsuarioController::class, 'consentimento']);
            Route::delete('/usuarios/me', [UsuarioController::class, 'destroy']);
        });

        // Pedidos (Fluxo A): criação por CLIENTE, ATENDENTE e GERENTE; consulta conforme o escopo do perfil
        Route::post('/pedidos', [PedidoController::class, 'store'])->middleware('perfil:CLIENTE,ATENDENTE,GERENTE');
        Route::get('/pedidos', [PedidoController::class, 'index']);
        Route::get('/pedidos/{id}', [PedidoController::class, 'show'])->whereNumber('id');
        Route::patch('/pedidos/{id}/status', [PedidoController::class, 'atualizarStatus'])
            ->whereNumber('id')
            ->middleware('perfil:COZINHA,ATENDENTE,GERENTE');
        Route::post('/pedidos/{id}/cancelar', [PedidoController::class, 'cancelar'])
            ->whereNumber('id')
            ->middleware('perfil:CLIENTE,ATENDENTE,GERENTE');
        Route::post('/pedidos/{id}/pagamentos', [PedidoController::class, 'novoPagamento'])
            ->whereNumber('id')
            ->middleware('perfil:CLIENTE,ATENDENTE,GERENTE');

        // Fidelidade: Cliente (próprio saldo) e Gerente (com clienteId, auditado)
        Route::middleware('perfil:CLIENTE,GERENTE')->group(function () {
            Route::get('/fidelidade/saldo', [FidelidadeController::class, 'saldo']);
            Route::get('/fidelidade/historico', [FidelidadeController::class, 'historico']);
        });

        // Consulta de estoque: Gerente (qualquer unidade) e Atendente (a própria)
        Route::get('/estoque', [EstoqueController::class, 'index'])->middleware('perfil:GERENTE,ATENDENTE');

        // Administração do catálogo e do estoque (somente GERENTE)
        Route::middleware('perfil:GERENTE')->group(function () {
            Route::post('/unidades', [UnidadeController::class, 'store']);
            Route::put('/unidades/{id}', [UnidadeController::class, 'update'])->whereNumber('id');
            Route::put('/unidades/{id}/cardapio/{produtoId}', [UnidadeController::class, 'definirItem'])
                ->whereNumber(['id', 'produtoId']);

            Route::get('/auditorias', [AuditoriaController::class, 'index']);

            Route::post('/estoque/movimentos', [EstoqueController::class, 'movimentar']);

            Route::post('/produtos', [ProdutoController::class, 'store']);
            Route::put('/produtos/{id}', [ProdutoController::class, 'update'])->whereNumber('id');
            Route::delete('/produtos/{id}', [ProdutoController::class, 'destroy'])->whereNumber('id');
        });
    });
});
