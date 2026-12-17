<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** A documentação Swagger (public/docs/openapi.yaml) deve refletir exatamente as rotas reais da API. */
class OpenApiTest extends TestCase
{
    private const METODOS = ['get', 'post', 'put', 'patch', 'delete'];

    /** @return array<int, string> operações documentadas, no formato "GET /pedidos/{id}" */
    private function operacoesDocumentadas(): array
    {
        $linhas = file(public_path('docs/openapi.yaml'), FILE_IGNORE_NEW_LINES);
        $operacoes = [];
        $caminho = null;
        $dentroDePaths = false;

        foreach ($linhas as $linha) {
            if (preg_match('/^paths:/', $linha)) {
                $dentroDePaths = true;
                continue;
            }
            if ($dentroDePaths && preg_match('/^\S/', $linha)) {
                break; // próxima seção de nível raiz (components)
            }
            if ($dentroDePaths && preg_match('/^  (\/\S*):$/', $linha, $m)) {
                $caminho = $m[1];
            } elseif ($dentroDePaths && $caminho !== null && preg_match('/^    (get|post|put|patch|delete):$/', $linha, $m)) {
                $operacoes[] = strtoupper($m[1]) . ' ' . $caminho;
            }
        }

        sort($operacoes);

        return $operacoes;
    }

    /** @return array<int, string> */
    private function operacoesReais(): array
    {
        $operacoes = [];
        foreach (Route::getRoutes() as $rota) {
            if (! str_starts_with($rota->uri(), 'api/v1/')) {
                continue;
            }
            foreach ($rota->methods() as $metodo) {
                if (in_array(strtolower($metodo), self::METODOS, true)) {
                    $operacoes[] = $metodo . ' /' . substr($rota->uri(), strlen('api/v1/'));
                }
            }
        }

        sort($operacoes);

        return $operacoes;
    }

    public function test_openapi_documenta_exatamente_as_rotas_da_api(): void
    {
        $this->assertFileExists(public_path('docs/openapi.yaml'));
        $this->assertSame($this->operacoesReais(), $this->operacoesDocumentadas());
    }

    public function test_pagina_do_swagger_existe(): void
    {
        $this->assertFileExists(public_path('docs/index.html'));
        $this->assertStringContainsString('openapi.yaml', file_get_contents(public_path('docs/index.html')));
    }
}
