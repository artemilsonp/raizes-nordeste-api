<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class SaudeController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            // Consulta mínima, só para confirmar que o banco responde.
            DB::select('select 1');
            $banco = 'ok';
        } catch (Throwable) {
            $banco = 'indisponivel';
        }

        // 503 quando o banco está indisponível, para o monitoramento detectar a falha.
        return response()->json([
            'status' => $banco === 'ok' ? 'ok' : 'degradado',
            'banco' => $banco,
            'timestamp' => now()->toIso8601String(),
        ], $banco === 'ok' ? 200 : 503);
    }
}
