<?php

namespace Tests\Feature;

use App\Domain\Models\Estoque;
use App\Domain\Models\Pagamento;
use App\Domain\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Cancelamento com estorno (E07) e nova tentativa de pagamento (E08). */
class PedidoCancelamentoPagamentoTest extends TestCase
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

    private function saldo(int $produtoId = 1, int $unidadeId = 1): int
    {
        return (int) Estoque::where('unidade_id', $unidadeId)->where('produto_id', $produtoId)->value('quantidade');
    }

    /** Cria um pedido como o cliente 1 (2 unidades do produto 1) e devolve o id. @param array<string, string> $cab */
    private function criarPedido(array $cab = [], array $itens = [['produtoId' => 1, 'quantidade' => 2]]): int
    {
        $this->como('cliente@raizes.test');

        return $this->postJson('/api/v1/pedidos', [
            'canalPedido' => 'APP',
            'unidadeId' => 1,
            'itens' => $itens,
            'formaPagamento' => 'MOCK',
        ], $cab)->assertStatus(201)->json('id');
    }

    private function pendente(): int
    {
        return $this->criarPedido(['X-Mock-Pagamento' => 'TIMEOUT']);
    }

    /** @param array<string, string> $cab */
    private function pagar(int $id, array $cab = []): TestResponse
    {
        return $this->postJson("/api/v1/pedidos/{$id}/pagamentos", ['formaPagamento' => 'MOCK'], $cab);
    }

    private function cancelar(int $id, string $motivo = 'Cliente desistiu'): TestResponse
    {
        return $this->postJson("/api/v1/pedidos/{$id}/cancelar", ['motivo' => $motivo]);
    }

    // ---------- cancelamento ----------

    public function test_cliente_cancela_pedido_com_pagamento_pendente_e_o_estoque_volta(): void
    {
        $id = $this->pendente();
        $this->assertSame(98, $this->saldo());

        $this->cancelar($id)
            ->assertOk()
            ->assertJsonPath('id', $id)
            ->assertJsonPath('status', 'CANCELADO')
            ->assertJsonPath('estoqueEstornado', true);

        $this->assertSame(100, $this->saldo());
        $this->assertDatabaseHas('pedidos', ['id' => $id, 'status' => 'CANCELADO']);
        $this->assertDatabaseHas('movimentos_estoque', ['tipo' => 'ESTORNO', 'quantidade' => 2, 'pedido_id' => $id]);
        $this->assertDatabaseHas('auditorias', ['acao' => 'pedido.cancelado', 'entidade_id' => $id]);
    }

    public function test_atendente_cancela_pedido_em_preparo_e_estorna_todos_os_itens(): void
    {
        $id = $this->criarPedido([], [['produtoId' => 1, 'quantidade' => 2], ['produtoId' => 2, 'quantidade' => 3]]);
        $this->assertSame(98, $this->saldo(1));
        $this->assertSame(97, $this->saldo(2));

        $this->como('atendente@raizes.test');
        $this->cancelar($id, 'Cliente não retirou')->assertOk()->assertJsonPath('status', 'CANCELADO');

        $this->assertSame(100, $this->saldo(1));
        $this->assertSame(100, $this->saldo(2));
    }

    public function test_gerente_cancela_pedido_pronto(): void
    {
        $id = $this->criarPedido();
        $this->como('cozinha@raizes.test');
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'PRONTO'])->assertOk();

        $this->como('gerente@raizes.test');
        $this->cancelar($id)->assertOk()->assertJsonPath('status', 'CANCELADO');
        $this->assertSame(100, $this->saldo());
    }

    public function test_cliente_nao_cancela_pedido_ja_pago(): void
    {
        $id = $this->criarPedido(); // aprovado -> EM_PREPARO

        $this->como('cliente@raizes.test');
        $this->cancelar($id)
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');

        $this->assertDatabaseHas('pedidos', ['id' => $id, 'status' => 'EM_PREPARO']);
        $this->assertSame(98, $this->saldo());
    }

    public function test_pedido_cancelado_nao_pode_ser_cancelado_de_novo_nem_estorna_duas_vezes(): void
    {
        $id = $this->pendente();
        $this->cancelar($id)->assertOk();

        $this->cancelar($id)
            ->assertStatus(409)
            ->assertJsonPath('erro.codigo', 'PEDIDO_NAO_CANCELAVEL');

        $this->assertSame(100, $this->saldo()); // continua 100, e não 102
    }

    public function test_pedido_entregue_nao_pode_ser_cancelado(): void
    {
        $id = $this->criarPedido();
        $this->como('gerente@raizes.test');
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'PRONTO'])->assertOk();
        $this->patchJson("/api/v1/pedidos/{$id}/status", ['status' => 'ENTREGUE'])->assertOk();

        $this->cancelar($id)
            ->assertStatus(409)
            ->assertJsonPath('erro.codigo', 'PEDIDO_NAO_CANCELAVEL');

        $this->assertSame(98, $this->saldo());
    }

    public function test_cancelar_sem_motivo_retorna_422(): void
    {
        $id = $this->pendente();

        $this->postJson("/api/v1/pedidos/{$id}/cancelar", [])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'VALIDACAO_FALHOU')
            ->assertJsonPath('erro.detalhes.0.campo', 'motivo');

        $this->assertDatabaseHas('pedidos', ['id' => $id, 'status' => 'PAGAMENTO_PENDENTE']);
    }

    public function test_cancelar_pedido_inexistente_retorna_404(): void
    {
        $this->como('gerente@raizes.test');

        $this->cancelar(99999)->assertStatus(404)->assertJsonPath('erro.codigo', 'PEDIDO_NAO_ENCONTRADO');
    }

    public function test_outro_cliente_nao_cancela_pedido_alheio(): void
    {
        $id = $this->pendente();

        $this->como('cliente2@raizes.test');
        $this->cancelar($id)->assertStatus(403)->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');
        $this->assertDatabaseHas('pedidos', ['id' => $id, 'status' => 'PAGAMENTO_PENDENTE']);
    }

    public function test_atendente_de_outra_unidade_nao_cancela(): void
    {
        $id = $this->pendente();

        $atendente = Usuario::where('email', 'atendente@raizes.test')->first();
        $atendente->unidade_id = 2;
        $atendente->save();

        Sanctum::actingAs($atendente->fresh());
        $this->cancelar($id)->assertStatus(403);
    }

    public function test_cozinha_nao_cancela_pedido(): void
    {
        $id = $this->pendente();

        $this->como('cozinha@raizes.test');
        $this->cancelar($id)->assertStatus(403)->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');
    }

    public function test_cancelar_sem_token_retorna_401(): void
    {
        $this->postJson('/api/v1/pedidos/1/cancelar', ['motivo' => 'teste'])->assertStatus(401);
    }

    // ---------- nova tentativa de pagamento ----------

    public function test_nova_tentativa_aprovada_leva_o_pedido_para_em_preparo(): void
    {
        $id = $this->pendente();

        $this->pagar($id, ['X-Mock-Pagamento' => 'APROVADO'])
            ->assertOk()
            ->assertJsonPath('pedidoId', $id)
            ->assertJsonPath('status', 'APROVADO')
            ->assertJsonPath('pedidoStatus', 'EM_PREPARO')
            ->assertJsonPath('motivo', null);

        $this->assertSame(98, $this->saldo()); // o estoque já estava reservado
        $this->assertSame(2, Pagamento::where('pedido_id', $id)->count()); // histórico das duas tentativas
    }

    public function test_resposta_da_nova_tentativa_traz_a_transacao_mock(): void
    {
        $id = $this->pendente();

        $transacao = $this->pagar($id)->assertOk()->json('transacaoExterna');

        $this->assertStringStartsWith('MOCK-', $transacao);
    }

    public function test_nova_tentativa_recusada_cancela_o_pedido_e_devolve_o_estoque(): void
    {
        $id = $this->pendente();

        $this->pagar($id, ['X-Mock-Pagamento' => 'RECUSADO'])
            ->assertOk()
            ->assertJsonPath('status', 'RECUSADO')
            ->assertJsonPath('pedidoStatus', 'CANCELADO');

        $this->assertSame(100, $this->saldo());
        $this->assertDatabaseHas('movimentos_estoque', ['tipo' => 'ESTORNO', 'pedido_id' => $id]);
    }

    public function test_nova_tentativa_com_timeout_mantem_o_pedido_pendente(): void
    {
        $id = $this->pendente();

        $this->pagar($id, ['X-Mock-Pagamento' => 'TIMEOUT'])
            ->assertOk()
            ->assertJsonPath('status', 'TIMEOUT')
            ->assertJsonPath('pedidoStatus', 'PAGAMENTO_PENDENTE');

        $this->assertSame(98, $this->saldo());
        $this->assertSame(2, Pagamento::where('pedido_id', $id)->count());
    }

    public function test_depois_de_aprovado_o_pedido_mostra_o_pagamento_mais_recente(): void
    {
        $id = $this->pendente();
        $this->pagar($id)->assertOk();

        $this->getJson("/api/v1/pedidos/{$id}")
            ->assertOk()
            ->assertJsonPath('status', 'EM_PREPARO')
            ->assertJsonPath('pagamento.status', 'APROVADO');
    }

    public function test_pedido_que_nao_esta_pendente_retorna_409(): void
    {
        $id = $this->criarPedido(); // EM_PREPARO

        $this->pagar($id)
            ->assertStatus(409)
            ->assertJsonPath('erro.codigo', 'PAGAMENTO_NAO_PENDENTE');

        $this->assertSame(1, Pagamento::where('pedido_id', $id)->count());
    }

    public function test_nao_se_paga_duas_vezes_o_mesmo_pedido(): void
    {
        $id = $this->pendente();
        $this->pagar($id)->assertOk();

        $this->pagar($id)->assertStatus(409)->assertJsonPath('erro.codigo', 'PAGAMENTO_NAO_PENDENTE');
        $this->assertSame(2, Pagamento::where('pedido_id', $id)->count());
    }

    public function test_atendente_e_gerente_podem_refazer_o_pagamento(): void
    {
        $id = $this->pendente();
        $this->como('atendente@raizes.test');
        $this->pagar($id, ['X-Mock-Pagamento' => 'TIMEOUT'])->assertOk();

        $this->como('gerente@raizes.test');
        $this->pagar($id)->assertOk()->assertJsonPath('pedidoStatus', 'EM_PREPARO');
    }

    public function test_outro_cliente_nao_paga_pedido_alheio(): void
    {
        $id = $this->pendente();

        $this->como('cliente2@raizes.test');
        $this->pagar($id)->assertStatus(403)->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');
    }

    public function test_cozinha_nao_refaz_pagamento(): void
    {
        $id = $this->pendente();

        $this->como('cozinha@raizes.test');
        $this->pagar($id)->assertStatus(403);
    }

    public function test_pagamento_de_pedido_inexistente_retorna_404(): void
    {
        $this->como('cliente@raizes.test');

        $this->pagar(99999)->assertStatus(404)->assertJsonPath('erro.codigo', 'PEDIDO_NAO_ENCONTRADO');
    }

    public function test_pagamento_sem_token_retorna_401(): void
    {
        $this->postJson('/api/v1/pedidos/1/pagamentos', ['formaPagamento' => 'MOCK'])->assertStatus(401);
    }

    public function test_cabecalho_de_simulacao_invalido_retorna_422(): void
    {
        $id = $this->pendente();

        $this->pagar($id, ['X-Mock-Pagamento' => 'TALVEZ'])
            ->assertStatus(422)
            ->assertJsonPath('erro.detalhes.0.campo', 'X-Mock-Pagamento');

        $this->assertSame(1, Pagamento::where('pedido_id', $id)->count());
    }
}
