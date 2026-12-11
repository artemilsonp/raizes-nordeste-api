<?php

namespace App\Http\Erros;

use App\Domain\Exceptions\RegraDeNegocioException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Padroniza TODAS as falhas da API no mesmo formato JSON:
 * { "erro": { codigo, mensagem, detalhes[], caminho, timestamp } }
 */
final class TratadorDeExcecoes
{
    /** Campos cuja falha de validação tem um código de erro próprio. */
    private const CODIGO_POR_CAMPO = [
        'canalPedido' => 'CANAL_PEDIDO_INVALIDO',
    ];

    public static function registrar(Exceptions $exceptions): void
    {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $r, Throwable $e) => $r->is('api/*') || $r->expectsJson()
        );

        $exceptions->render(function (RegraDeNegocioException $e, Request $r) {
            return self::api($r)
                ? self::resposta($r, $e->status(), $e->codigo(), $e->getMessage(), $e->detalhes())
                : null;
        });

        $exceptions->render(function (ValidationException $e, Request $r) {
            if (! self::api($r)) {
                return null;
            }

            $detalhes = [];
            $codigo = 'VALIDACAO_FALHOU';
            foreach ($e->errors() as $campo => $mensagens) {
                foreach ($mensagens as $mensagem) {
                    $detalhes[] = ['campo' => $campo, 'mensagem' => $mensagem];
                }
                $codigo = self::CODIGO_POR_CAMPO[$campo] ?? $codigo;
            }

            return self::resposta($r, 422, $codigo, 'Os dados enviados são inválidos.', $detalhes);
        });

        $exceptions->render(function (AuthenticationException $e, Request $r) {
            return self::api($r)
                ? self::resposta($r, 401, 'NAO_AUTENTICADO', 'Autenticação necessária: informe um token válido.')
                : null;
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $r) {
            if (! self::api($r)) {
                return null;
            }

            $status = $e->getStatusCode();
            [$codigo, $mensagem] = match ($status) {
                403 => ['SEM_PERMISSAO', 'Você não tem permissão para realizar esta operação.'],
                404 => ['RECURSO_NAO_ENCONTRADO', 'O recurso solicitado não foi encontrado.'],
                405 => ['METODO_NAO_PERMITIDO', 'Método HTTP não permitido para esta rota.'],
                429 => ['MUITAS_TENTATIVAS', 'Muitas requisições. Tente novamente em instantes.'],
                default => ['ERRO_HTTP', $e->getMessage() !== '' ? $e->getMessage() : 'Não foi possível processar a requisição.'],
            };

            return self::resposta($r, $status, $codigo, $mensagem);
        });

        // Último recurso: qualquer erro inesperado vira 500 no formato padrão, sem vazar detalhes.
        $exceptions->render(function (Throwable $e, Request $r) {
            if (! self::api($r) || $e instanceof HttpResponseException) {
                return null;
            }

            $detalhes = config('app.debug')
                ? [['campo' => null, 'mensagem' => get_class($e) . ': ' . $e->getMessage()]]
                : [];

            return self::resposta($r, 500, 'ERRO_INTERNO', 'Erro interno do servidor.', $detalhes);
        });
    }

    private static function api(Request $r): bool
    {
        return $r->is('api/*') || $r->expectsJson();
    }

    /** @param array<int, array{campo: ?string, mensagem: string}> $detalhes */
    private static function resposta(Request $r, int $status, string $codigo, string $mensagem, array $detalhes = []): JsonResponse
    {
        return response()->json([
            'erro' => [
                'codigo' => $codigo,
                'mensagem' => $mensagem,
                'detalhes' => $detalhes,
                'caminho' => '/' . ltrim($r->path(), '/'),
                'timestamp' => now()->toIso8601String(),
            ],
        ], $status);
    }
}
