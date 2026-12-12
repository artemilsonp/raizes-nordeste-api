<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Clientes como o Postman não enviam "Accept: application/json"; a API deve responder 401 em JSON mesmo assim. */
class SemCabecalhoAcceptTest extends TestCase
{
    use RefreshDatabase;

    public function test_rota_protegida_sem_token_e_sem_accept_retorna_401_em_json(): void
    {
        $this->get('/api/v1/usuarios/me', ['Accept' => '*/*'])
            ->assertStatus(401)
            ->assertJsonPath('erro.codigo', 'NAO_AUTENTICADO');
    }
}
