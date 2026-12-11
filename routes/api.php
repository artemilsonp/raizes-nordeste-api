<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SaudeController;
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

    // Autenticadas (Bearer token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/usuarios/me', [UsuarioController::class, 'me']);

        Route::middleware('perfil:CLIENTE')->group(function () {
            Route::patch('/usuarios/me/consentimento', [UsuarioController::class, 'consentimento']);
            Route::delete('/usuarios/me', [UsuarioController::class, 'destroy']);
        });
    });
});
