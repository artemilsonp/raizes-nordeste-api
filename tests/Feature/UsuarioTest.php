<?php

namespace Tests\Feature;

use App\Domain\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UsuarioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function dadosValidos(array $extra = []): array
    {
        return array_merge([
            'nome' => 'Ana Lima',
            'email' => 'ana@exemplo.com',
            'senha' => 'Senha@123',
        ], $extra);
    }

    public function test_cadastro_de_cliente_retorna_201_sem_expor_senha(): void
    {
        $this->postJson('/api/v1/usuarios', $this->dadosValidos([
            'consentimentoFidelidade' => true,
            'versaoTermo' => 'v1.0',
            'dataNascimento' => '1995-04-20',
        ]))
            ->assertStatus(201)
            ->assertJsonPath('perfil', 'CLIENTE')
            ->assertJsonPath('consentimentoFidelidade', true)
            ->assertJsonMissingPath('senha')
            ->assertJsonMissingPath('senha_hash');

        $usuario = Usuario::where('email', 'ana@exemplo.com')->first();
        $this->assertNotSame('Senha@123', $usuario->senha_hash); // senha com hash
        $this->assertDatabaseHas('contas_fidelidade', ['usuario_id' => $usuario->id]);
    }

    public function test_email_duplicado_retorna_409(): void
    {
        $this->postJson('/api/v1/usuarios', $this->dadosValidos(['email' => 'cliente@raizes.test']))
            ->assertStatus(409)
            ->assertJsonPath('erro.codigo', 'EMAIL_JA_CADASTRADO');
    }

    public function test_t13_campos_invalidos_retornam_422(): void
    {
        $this->postJson('/api/v1/usuarios', ['nome' => 'A', 'email' => 'nao-e-email', 'senha' => '123'])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'VALIDACAO_FALHOU')
            ->assertJsonStructure(['erro' => ['detalhes' => [['campo', 'mensagem']]]]);
    }

    public function test_data_de_nascimento_sem_consentimento_retorna_422(): void
    {
        $this->postJson('/api/v1/usuarios', $this->dadosValidos(['dataNascimento' => '1990-01-01']))
            ->assertStatus(422);
    }

    public function test_consentimento_exige_versao_do_termo(): void
    {
        $this->postJson('/api/v1/usuarios', $this->dadosValidos(['consentimentoFidelidade' => true]))
            ->assertStatus(422);
    }

    public function test_criar_perfil_privilegiado_sem_token_retorna_403(): void
    {
        $this->postJson('/api/v1/usuarios', $this->dadosValidos(['perfil' => 'GERENTE']))
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');
    }

    public function test_cliente_nao_pode_criar_perfil_privilegiado(): void
    {
        Sanctum::actingAs(Usuario::where('email', 'cliente@raizes.test')->first());

        $this->postJson('/api/v1/usuarios', $this->dadosValidos(['perfil' => 'ATENDENTE', 'unidadeId' => 1]))
            ->assertStatus(403);
    }

    public function test_gerente_cria_atendente_com_unidade(): void
    {
        Sanctum::actingAs(Usuario::where('email', 'gerente@raizes.test')->first());

        $this->postJson('/api/v1/usuarios', $this->dadosValidos(['perfil' => 'ATENDENTE', 'unidadeId' => 2]))
            ->assertStatus(201)
            ->assertJsonPath('perfil', 'ATENDENTE')
            ->assertJsonPath('unidadeId', 2);
    }

    public function test_atendente_exige_unidade_de_lotacao(): void
    {
        Sanctum::actingAs(Usuario::where('email', 'gerente@raizes.test')->first());

        $this->postJson('/api/v1/usuarios', $this->dadosValidos(['perfil' => 'ATENDENTE']))
            ->assertStatus(422);
    }

    public function test_t12_perfil_sem_permissao_retorna_403(): void
    {
        // Atendente tenta usar rota exclusiva de CLIENTE.
        Sanctum::actingAs(Usuario::where('email', 'atendente@raizes.test')->first());

        $this->deleteJson('/api/v1/usuarios/me')
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');
    }

    public function test_revogar_consentimento_remove_data_de_nascimento_e_audita(): void
    {
        $cliente = Usuario::where('email', 'cliente@raizes.test')->first();
        $this->assertNotNull($cliente->data_nascimento);
        Sanctum::actingAs($cliente);

        $this->patchJson('/api/v1/usuarios/me/consentimento', [
            'consentimentoFidelidade' => false,
            'versaoTermo' => 'v1.0',
        ])->assertOk()->assertJsonPath('consentimentoFidelidade', false);

        $cliente->refresh();
        $this->assertFalse($cliente->consentimento_fidelidade);
        $this->assertNull($cliente->data_nascimento);
        $this->assertDatabaseHas('auditorias', ['acao' => 'usuario.consentimento_alterado', 'entidade_id' => $cliente->id]);
    }

    public function test_excluir_conta_anonimiza_dados_e_revoga_tokens(): void
    {
        $cliente = Usuario::where('email', 'cliente@raizes.test')->first();
        Sanctum::actingAs($cliente);

        $this->deleteJson('/api/v1/usuarios/me')->assertNoContent();

        $cliente->refresh();
        $this->assertSame('Cliente anonimizado', $cliente->nome);
        $this->assertStringEndsWith('@anonimo.invalid', $cliente->email);
        $this->assertNull($cliente->data_nascimento);
        $this->assertNotNull($cliente->anonimizado_em);
        $this->assertDatabaseHas('auditorias', ['acao' => 'usuario.anonimizado', 'entidade_id' => $cliente->id]);
    }

    public function test_usuario_anonimizado_nao_consegue_logar(): void
    {
        $cliente = Usuario::where('email', 'cliente@raizes.test')->first();
        Sanctum::actingAs($cliente);
        $this->deleteJson('/api/v1/usuarios/me')->assertNoContent();

        $this->postJson('/api/v1/auth/login', ['email' => 'cliente@raizes.test', 'senha' => 'Senha@123'])
            ->assertStatus(401);
    }
}
