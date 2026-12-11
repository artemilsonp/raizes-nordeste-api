<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutenticacaoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_t01_login_valido_retorna_token(): void
    {
        $resposta = $this->postJson('/api/v1/auth/login', [
            'email' => 'gerente@raizes.test',
            'senha' => 'Senha@123',
        ]);

        $resposta->assertOk()
            ->assertJsonStructure(['accessToken', 'tokenType', 'expiraEm', 'usuario' => ['id', 'nome', 'perfil']])
            ->assertJsonPath('tokenType', 'Bearer')
            ->assertJsonPath('usuario.perfil', 'GERENTE');
    }

    public function test_login_com_senha_errada_retorna_401_no_formato_padrao(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'gerente@raizes.test', 'senha' => 'errada'])
            ->assertStatus(401)
            ->assertJsonPath('erro.codigo', 'CREDENCIAIS_INVALIDAS')
            ->assertJsonStructure(['erro' => ['codigo', 'mensagem', 'detalhes', 'caminho', 'timestamp']]);
    }

    public function test_login_com_campos_ausentes_retorna_422(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'VALIDACAO_FALHOU');
    }

    public function test_t11_rota_protegida_sem_token_retorna_401(): void
    {
        $this->getJson('/api/v1/usuarios/me')
            ->assertStatus(401)
            ->assertJsonPath('erro.codigo', 'NAO_AUTENTICADO');
    }

    public function test_token_emitido_no_login_acessa_rota_protegida(): void
    {
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'cliente@raizes.test',
            'senha' => 'Senha@123',
        ])->json('accessToken');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/usuarios/me')
            ->assertOk()
            ->assertJsonPath('email', 'cliente@raizes.test')
            ->assertJsonMissingPath('senha_hash')
            ->assertJsonMissingPath('senhaHash');
    }

    public function test_logout_revoga_o_token(): void
    {
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'cliente@raizes.test',
            'senha' => 'Senha@123',
        ])->json('accessToken');

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_gera_registro_de_auditoria(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'gerente@raizes.test', 'senha' => 'Senha@123'])->assertOk();

        $this->assertDatabaseHas('auditorias', ['acao' => 'auth.login', 'entidade' => 'usuarios']);
    }

    public function test_health_responde_200(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('status', 'ok');
    }

    public function test_rota_inexistente_retorna_404_no_formato_padrao(): void
    {
        $this->getJson('/api/v1/nao-existe')
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'RECURSO_NAO_ENCONTRADO');
    }
}
