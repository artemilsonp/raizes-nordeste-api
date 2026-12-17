<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** As mensagens de validação padrão do Laravel saem em português. */
class MensagensPtBrTest extends TestCase
{
    use RefreshDatabase;

    public function test_validacao_padrao_sai_em_portugues(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonPath('erro.detalhes.0.campo', 'email')
            ->assertJsonPath('erro.detalhes.0.mensagem', 'O campo email é obrigatório.')
            ->assertJsonPath('erro.detalhes.1.mensagem', 'O campo senha é obrigatório.');
    }
}
