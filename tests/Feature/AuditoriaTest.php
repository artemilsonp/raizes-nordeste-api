<?php

namespace Tests\Feature;

use App\Domain\Models\Auditoria;
use App\Domain\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Consulta de auditoria (GET /auditorias): somente Gerente, com filtros e paginação. */
class AuditoriaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function como(string $email): void
    {
        Sanctum::actingAs(Usuario::where('email', $email)->first());
    }

    private function criarPedido(string $email = 'cliente@raizes.test'): TestResponse
    {
        $this->como($email);

        return $this->postJson('/api/v1/pedidos', [
            'canalPedido' => 'APP',
            'unidadeId' => 1,
            'itens' => [['produtoId' => 1, 'quantidade' => 2]],
            'formaPagamento' => 'MOCK',
        ]);
    }

    // ---------- consulta pelo Gerente ----------

    public function test_t10_gerente_consulta_registro_de_pedido_criado(): void
    {
        $pedidoId = $this->criarPedido()->assertStatus(201)->json('id');

        $this->como('gerente@raizes.test');
        $this->getJson('/api/v1/auditorias?acao=pedido.criado')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.acao', 'pedido.criado')
            ->assertJsonPath('data.0.entidade', 'pedidos')
            ->assertJsonPath('data.0.entidadeId', $pedidoId)
            ->assertJsonPath('data.0.usuario.perfil', 'CLIENTE')
            ->assertJsonPath('data.0.usuario.nome', Usuario::where('email', 'cliente@raizes.test')->value('nome'))
            ->assertJsonPath('data.0.dadosDepois.canalPedido', 'APP')
            ->assertJsonStructure(['data' => [['id', 'acao', 'entidade', 'entidadeId', 'usuario', 'dadosAntes', 'dadosDepois', 'ip', 'criadoEm']], 'meta']);
    }

    public function test_registro_guarda_o_ip_de_origem(): void
    {
        $this->criarPedido()->assertStatus(201);

        $this->como('gerente@raizes.test');
        $this->assertNotEmpty($this->getJson('/api/v1/auditorias?acao=pedido.criado')->json('data.0.ip'));
    }

    public function test_mudanca_de_status_gera_registro_com_antes_e_depois(): void
    {
        $pedidoId = $this->criarPedido()->json('id');

        $this->como('cozinha@raizes.test');
        $this->patchJson("/api/v1/pedidos/{$pedidoId}/status", ['status' => 'PRONTO'])->assertStatus(200);

        $this->como('gerente@raizes.test');
        $this->getJson('/api/v1/auditorias?acao=pedido.status_alterado')
            ->assertStatus(200)
            ->assertJsonPath('data.0.entidadeId', $pedidoId)
            ->assertJsonPath('data.0.usuario.perfil', 'COZINHA')
            ->assertJsonPath('data.0.dadosAntes.status', 'EM_PREPARO')
            ->assertJsonPath('data.0.dadosDepois.status', 'PRONTO');
    }

    public function test_login_gera_registro_de_auditoria(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'gerente@raizes.test', 'senha' => 'Senha@123'])->assertStatus(200);

        $this->como('gerente@raizes.test');
        $this->getJson('/api/v1/auditorias?acao=auth.login')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.usuario.perfil', 'GERENTE');
    }

    public function test_registros_nao_expoem_senha_nem_token(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'cliente@raizes.test', 'senha' => 'Senha@123'])->assertStatus(200);
        $this->criarPedido();

        $this->como('gerente@raizes.test');
        $corpo = $this->getJson('/api/v1/auditorias?limit=100')->assertStatus(200)->getContent();

        $this->assertStringNotContainsString('Senha@123', $corpo);
        $this->assertStringNotContainsString('senha_hash', $corpo);
        $this->assertStringNotContainsString('accessToken', $corpo);
    }

    // ---------- filtros e paginação ----------

    public function test_filtra_por_entidade_e_entidade_id(): void
    {
        $pedidoId = $this->criarPedido()->json('id');
        $this->criarPedido();

        $this->como('gerente@raizes.test');
        $this->getJson("/api/v1/auditorias?entidade=pedidos&entidadeId={$pedidoId}")
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.entidadeId', $pedidoId);
    }

    public function test_filtra_por_usuario(): void
    {
        $this->criarPedido('cliente@raizes.test');
        $atendenteId = Usuario::where('email', 'atendente@raizes.test')->value('id');
        $this->criarPedido('atendente@raizes.test');

        $this->como('gerente@raizes.test');
        $resposta = $this->getJson("/api/v1/auditorias?acao=pedido.criado&usuarioId={$atendenteId}")->assertStatus(200);

        $this->assertSame(1, $resposta->json('meta.total'));
        $this->assertSame('ATENDENTE', $resposta->json('data.0.usuario.perfil'));
    }

    public function test_filtra_por_periodo(): void
    {
        $this->criarPedido();
        $this->criarPedido();
        $ids = Auditoria::where('acao', 'pedido.criado')->orderBy('id')->pluck('id');
        Auditoria::where('id', $ids[0])->update(['criado_em' => '2026-01-10 12:00:00']);
        Auditoria::where('id', $ids[1])->update(['criado_em' => '2026-02-20 12:00:00']);

        $this->como('gerente@raizes.test');
        $this->getJson('/api/v1/auditorias?acao=pedido.criado&de=2026-01-01&ate=2026-01-31')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $ids[0]);

        $this->getJson('/api/v1/auditorias?acao=pedido.criado&de=2026-02-20&ate=2026-02-20')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $ids[1]);
    }

    public function test_lista_do_mais_recente_para_o_mais_antigo(): void
    {
        $this->criarPedido();
        $this->criarPedido();

        $this->como('gerente@raizes.test');
        $ids = collect($this->getJson('/api/v1/auditorias?acao=pedido.criado')->json('data'))->pluck('id')->all();

        $this->assertSame(collect($ids)->sortDesc()->values()->all(), $ids);
    }

    public function test_paginacao(): void
    {
        $this->criarPedido();
        $this->criarPedido();
        $this->criarPedido();

        $this->como('gerente@raizes.test');
        $this->getJson('/api/v1/auditorias?acao=pedido.criado&limit=2&page=2')
            ->assertStatus(200)
            ->assertJsonPath('meta.page', 2)
            ->assertJsonPath('meta.limit', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonCount(1, 'data');
    }

    public function test_filtros_invalidos_retornam_422(): void
    {
        $this->como('gerente@raizes.test');

        $this->getJson('/api/v1/auditorias?de=10-01-2026')
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'FILTRO_INVALIDO')
            ->assertJsonPath('erro.detalhes.0.campo', 'de');

        $this->getJson('/api/v1/auditorias?de=2026-02-01&ate=2026-01-01')
            ->assertStatus(422)->assertJsonPath('erro.codigo', 'FILTRO_INVALIDO');
        $this->getJson('/api/v1/auditorias?entidadeId=abc')->assertStatus(422)->assertJsonPath('erro.codigo', 'FILTRO_INVALIDO');
        $this->getJson('/api/v1/auditorias?limit=101')->assertStatus(422)->assertJsonPath('erro.codigo', 'FILTRO_INVALIDO');
        $this->getJson('/api/v1/auditorias?page=0')->assertStatus(422)->assertJsonPath('erro.codigo', 'FILTRO_INVALIDO');
    }

    // ---------- permissões ----------

    public function test_sem_token_retorna_401(): void
    {
        $this->getJson('/api/v1/auditorias')
            ->assertStatus(401)
            ->assertJsonPath('erro.codigo', 'NAO_AUTENTICADO');
    }

    public function test_outros_perfis_recebem_403(): void
    {
        foreach (['cliente@raizes.test', 'atendente@raizes.test', 'cozinha@raizes.test'] as $email) {
            $this->como($email);
            $this->getJson('/api/v1/auditorias')
                ->assertStatus(403)
                ->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');
        }
    }
}
