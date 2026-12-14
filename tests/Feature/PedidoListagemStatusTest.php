<?php

namespace Tests\Feature;

use App\Domain\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Listagem de pedidos (E05) e atualização de status (E06). */
class PedidoListagemStatusTest extends TestCase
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

    /** @param array<string, mixed> $extra @param array<string, string> $cab */
    private function pedir(array $extra = [], array $cab = []): TestResponse
    {
        return $this->postJson('/api/v1/pedidos', array_merge([
            'canalPedido' => 'TOTEM',
            'unidadeId' => 1,
            'itens' => [['produtoId' => 1, 'quantidade' => 1]],
            'formaPagamento' => 'MOCK',
        ], $extra), $cab);
    }

    /** Cria 3 pedidos: TOTEM e APP do cliente 1 (unidade 1) e BALCAO do gerente na unidade 2. */
    private function criarMassaDeDados(): void
    {
        $this->como('cliente@raizes.test');
        $this->pedir(['canalPedido' => 'TOTEM'])->assertStatus(201);
        $this->pedir(['canalPedido' => 'APP'], ['X-Mock-Pagamento' => 'TIMEOUT'])->assertStatus(201);

        $this->como('gerente@raizes.test');
        $this->pedir(['canalPedido' => 'BALCAO', 'unidadeId' => 2])->assertStatus(201);
    }

    // ---------- listagem ----------

    public function test_t07_gerente_filtra_pedidos_por_canal(): void
    {
        $this->criarMassaDeDados();

        $this->getJson('/api/v1/pedidos?canalPedido=TOTEM')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.canalPedido', 'TOTEM')
            ->assertJsonStructure(['data' => [['id', 'canalPedido', 'status', 'total', 'criadoEm']], 'meta' => ['page', 'limit', 'total']]);
    }

    public function test_gerente_ve_todos_e_o_mais_recente_vem_primeiro(): void
    {
        $this->criarMassaDeDados();

        $resposta = $this->getJson('/api/v1/pedidos')->assertOk()->assertJsonPath('meta.total', 3);

        $this->assertSame('BALCAO', $resposta->json('data.0.canalPedido'));
    }

    public function test_gerente_filtra_por_unidade_e_por_status(): void
    {
        $this->criarMassaDeDados();

        $this->getJson('/api/v1/pedidos?unidadeId=2')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/pedidos?status=PAGAMENTO_PENDENTE')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.canalPedido', 'APP');
    }

    public function test_paginacao_respeita_page_e_limit(): void
    {
        $this->criarMassaDeDados();

        $this->getJson('/api/v1/pedidos?limit=2&page=2')
            ->assertOk()
            ->assertJsonPath('meta.page', 2)
            ->assertJsonPath('meta.limit', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonCount(1, 'data');
    }

    public function test_cliente_so_ve_os_proprios_pedidos(): void
    {
        $this->criarMassaDeDados();

        $this->como('cliente@raizes.test');
        $this->getJson('/api/v1/pedidos')->assertOk()->assertJsonPath('meta.total', 2);

        $this->como('cliente2@raizes.test');
        $this->getJson('/api/v1/pedidos')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_cliente_nao_consegue_ampliar_o_escopo_com_filtro_de_unidade(): void
    {
        $this->criarMassaDeDados();

        $this->como('cliente@raizes.test');
        $this->getJson('/api/v1/pedidos?unidadeId=2')->assertOk()->assertJsonPath('meta.total', 2);
    }

    public function test_atendente_e_cozinha_veem_apenas_a_propria_unidade(): void
    {
        $this->criarMassaDeDados();

        foreach (['atendente@raizes.test', 'cozinha@raizes.test'] as $email) {
            $this->como($email);
            $this->getJson('/api/v1/pedidos')->assertOk()->assertJsonPath('meta.total', 2);
            $this->getJson('/api/v1/pedidos?unidadeId=2')->assertOk()->assertJsonPath('meta.total', 2);
        }
    }

    public function test_t11_listar_pedidos_sem_token_retorna_401(): void
    {
        $this->getJson('/api/v1/pedidos')
            ->assertStatus(401)
            ->assertJsonPath('erro.codigo', 'NAO_AUTENTICADO');
    }

    public function test_filtros_invalidos_retornam_422_filtro_invalido(): void
    {
        $this->como('gerente@raizes.test');

        $this->getJson('/api/v1/pedidos?canalPedido=FAX')
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'FILTRO_INVALIDO')
            ->assertJsonPath('erro.detalhes.0.campo', 'canalPedido');

        $this->getJson('/api/v1/pedidos?status=INEXISTENTE')->assertStatus(422)->assertJsonPath('erro.codigo', 'FILTRO_INVALIDO');
        $this->getJson('/api/v1/pedidos?limit=0')->assertStatus(422)->assertJsonPath('erro.codigo', 'FILTRO_INVALIDO');
        $this->getJson('/api/v1/pedidos?unidadeId=abc')->assertStatus(422)->assertJsonPath('erro.codigo', 'FILTRO_INVALIDO');
    }

    // ---------- atualização de status ----------

    private function pedidoEmPreparo(): int
    {
        $this->como('cliente@raizes.test');

        return $this->pedir()->assertStatus(201)->json('id');
    }

    public function test_t06_cozinha_marca_o_pedido_como_pronto(): void
    {
        $id = $this->pedidoEmPreparo();

        $this->como('cozinha@raizes.test');
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'PRONTO'])
            ->assertOk()
            ->assertJsonPath('id', $id)
            ->assertJsonPath('status', 'PRONTO')
            ->assertJsonStructure(['id', 'status', 'atualizadoEm']);

        $this->assertDatabaseHas('pedidos', ['id' => $id, 'status' => 'PRONTO']);
        $this->assertDatabaseHas('auditorias', ['acao' => 'pedido.status_alterado', 'entidade_id' => $id]);
    }

    public function test_fluxo_completo_ate_entregue(): void
    {
        $id = $this->pedidoEmPreparo();

        $this->como('atendente@raizes.test');
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'PRONTO'])->assertOk();
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'ENTREGUE'])
            ->assertOk()
            ->assertJsonPath('status', 'ENTREGUE');
    }

    public function test_t17_transicao_invalida_retorna_409(): void
    {
        $id = $this->pedidoEmPreparo();

        $this->como('cozinha@raizes.test');
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'ENTREGUE'])
            ->assertStatus(409)
            ->assertJsonPath('erro.codigo', 'TRANSICAO_INVALIDA');

        $this->assertDatabaseHas('pedidos', ['id' => $id, 'status' => 'EM_PREPARO']);
    }

    public function test_pedido_entregue_nao_muda_mais(): void
    {
        $id = $this->pedidoEmPreparo();

        $this->como('gerente@raizes.test');
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'PRONTO'])->assertOk();
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'ENTREGUE'])->assertOk();
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'PRONTO'])
            ->assertStatus(409)
            ->assertJsonPath('erro.codigo', 'TRANSICAO_INVALIDA');
    }

    public function test_repetir_o_mesmo_status_e_transicao_invalida(): void
    {
        $id = $this->pedidoEmPreparo();

        $this->como('cozinha@raizes.test');
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'EM_PREPARO'])
            ->assertStatus(409)
            ->assertJsonPath('erro.codigo', 'TRANSICAO_INVALIDA');
    }

    public function test_patch_nao_cancela_pedido_pois_cancelar_tem_fluxo_proprio(): void
    {
        $id = $this->pedidoEmPreparo();

        $this->como('gerente@raizes.test');
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'CANCELADO'])
            ->assertStatus(409)
            ->assertJsonPath('erro.codigo', 'TRANSICAO_INVALIDA');

        $this->assertDatabaseHas('pedidos', ['id' => $id, 'status' => 'EM_PREPARO']);
    }

    public function test_pedido_com_pagamento_pendente_nao_avanca_por_patch(): void
    {
        $this->como('cliente@raizes.test');
        $id = $this->pedir([], ['X-Mock-Pagamento' => 'TIMEOUT'])->assertStatus(201)->json('id');

        $this->como('gerente@raizes.test');
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'EM_PREPARO'])
            ->assertStatus(409)
            ->assertJsonPath('erro.codigo', 'TRANSICAO_INVALIDA');
    }

    public function test_status_ausente_ou_invalido_retorna_422(): void
    {
        $id = $this->pedidoEmPreparo();

        $this->como('cozinha@raizes.test');
        $this->patchJson("/api/v1/pedidos/{$id}/status", [])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'VALIDACAO_FALHOU')
            ->assertJsonPath('erro.detalhes.0.campo', 'status');

        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'VOANDO'])->assertStatus(422);
    }

    public function test_pedido_inexistente_retorna_404(): void
    {
        $this->como('cozinha@raizes.test');

        $this->patchJson('/api/v1/pedidos/99999/status', ['status' => 'PRONTO'])
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'PEDIDO_NAO_ENCONTRADO');
    }

    public function test_cliente_nao_atualiza_status(): void
    {
        $id = $this->pedidoEmPreparo();

        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'PRONTO'])
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');
    }

    public function test_status_sem_token_retorna_401(): void
    {
        $this->patchJson('/api/v1/pedidos/1/status', ['status' => 'PRONTO'])->assertStatus(401);
    }

    public function test_equipe_nao_atualiza_pedido_de_outra_unidade(): void
    {
        $this->como('gerente@raizes.test');
        $id = $this->pedir(['unidadeId' => 2])->assertStatus(201)->json('id');

        $this->como('cozinha@raizes.test'); // lotada na unidade 1
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'PRONTO'])
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');

        $this->assertDatabaseHas('pedidos', ['id' => $id, 'status' => 'EM_PREPARO']);
    }

    public function test_gerente_atualiza_pedido_de_qualquer_unidade(): void
    {
        $this->como('gerente@raizes.test');
        $id = $this->pedir(['unidadeId' => 2])->assertStatus(201)->json('id');

        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'PRONTO'])->assertOk();
    }
}
