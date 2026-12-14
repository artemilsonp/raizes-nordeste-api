<?php

namespace Tests\Feature;

use App\Domain\Models\Estoque;
use App\Domain\Models\ItemCardapio;
use App\Domain\Models\Pedido;
use App\Domain\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PedidoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function como(string $email): void
    {
        Sanctum::actingAs(Usuario::where('email', $email)->first());
    }

    private function saldo(int $unidadeId = 1, int $produtoId = 1): int
    {
        return (int) Estoque::where('unidade_id', $unidadeId)->where('produto_id', $produtoId)->value('quantidade');
    }

    /** @param array<string, mixed> $extra @param array<string, string> $cabecalhos */
    private function pedir(array $extra = [], array $cabecalhos = []): TestResponse
    {
        return $this->postJson('/api/v1/pedidos', array_merge([
            'canalPedido' => 'TOTEM',
            'unidadeId' => 1,
            'itens' => [['produtoId' => 1, 'quantidade' => 2]],
            'formaPagamento' => 'MOCK',
        ], $extra), $cabecalhos);
    }

    // ---------- caminho feliz e pagamento ----------

    public function test_t03_cliente_cria_pedido_aprovado_e_estoque_e_baixado(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir([], ['X-Mock-Pagamento' => 'APROVADO'])
            ->assertStatus(201)
            ->assertJsonPath('canalPedido', 'TOTEM')
            ->assertJsonPath('unidadeId', 1)
            ->assertJsonPath('status', 'EM_PREPARO')
            ->assertJsonPath('subtotal', 25)
            ->assertJsonPath('desconto', 0)
            ->assertJsonPath('total', 25)
            ->assertJsonPath('itens.0.produtoId', 1)
            ->assertJsonPath('itens.0.quantidade', 2)
            ->assertJsonPath('itens.0.precoUnitario', 12.5)
            ->assertJsonPath('pagamento.status', 'APROVADO')
            ->assertJsonPath('pagamento.valor', 25);

        $this->assertSame(98, $this->saldo());
        $this->assertDatabaseHas('movimentos_estoque', ['tipo' => 'SAIDA', 'quantidade' => 2]);
        $this->assertDatabaseHas('auditorias', ['acao' => 'pedido.criado', 'entidade' => 'pedidos']);
    }

    public function test_pagamento_aprovado_gera_identificador_de_transacao_mock(): void
    {
        $this->como('cliente@raizes.test');

        $transacao = $this->pedir()->assertStatus(201)->json('pagamento.transacaoExterna');

        $this->assertStringStartsWith('MOCK-', $transacao);
    }

    public function test_cliente_e_o_titular_mesmo_se_enviar_outro_clienteId(): void
    {
        $this->como('cliente@raizes.test');
        $outro = Usuario::where('email', 'cliente2@raizes.test')->value('id');

        $this->pedir(['clienteId' => $outro])
            ->assertStatus(201)
            ->assertJsonPath('clienteId', Usuario::where('email', 'cliente@raizes.test')->value('id'));
    }

    public function test_t04_pagamento_recusado_cancela_o_pedido_e_estorna_o_estoque(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir([], ['X-Mock-Pagamento' => 'RECUSADO'])
            ->assertStatus(201)
            ->assertJsonPath('status', 'CANCELADO')
            ->assertJsonPath('pagamento.status', 'RECUSADO');

        $this->assertSame(100, $this->saldo()); // saldo devolvido
        $this->assertDatabaseHas('movimentos_estoque', ['tipo' => 'SAIDA']);
        $this->assertDatabaseHas('movimentos_estoque', ['tipo' => 'ESTORNO', 'quantidade' => 2]);
        $this->assertDatabaseHas('auditorias', ['acao' => 'pedido.cancelado']);
    }

    public function test_t05_timeout_deixa_o_pedido_pendente_sem_erro_5xx(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir([], ['X-Mock-Pagamento' => 'TIMEOUT'])
            ->assertStatus(201)
            ->assertJsonPath('status', 'PAGAMENTO_PENDENTE')
            ->assertJsonPath('pagamento.status', 'TIMEOUT')
            ->assertJsonPath('pagamento.transacaoExterna', null);

        $this->assertSame(98, $this->saldo()); // estoque segue reservado
    }

    public function test_cabecalho_de_simulacao_invalido_retorna_422(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir([], ['X-Mock-Pagamento' => 'TALVEZ'])
            ->assertStatus(422)
            ->assertJsonPath('erro.detalhes.0.campo', 'X-Mock-Pagamento');

        $this->assertDatabaseCount('pedidos', 0);
    }

    // ---------- validação ----------

    public function test_t13_canal_ausente_retorna_422_com_codigo_proprio(): void
    {
        $this->como('cliente@raizes.test');

        $this->postJson('/api/v1/pedidos', [
            'unidadeId' => 1,
            'itens' => [['produtoId' => 1, 'quantidade' => 1]],
        ])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'CANAL_PEDIDO_INVALIDO')
            ->assertJsonPath('erro.detalhes.0.campo', 'canalPedido');
    }

    public function test_canal_fora_do_conjunto_retorna_422(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir(['canalPedido' => 'FAX'])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'CANAL_PEDIDO_INVALIDO');
    }

    public function test_t14_quantidade_negativa_retorna_422(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir(['itens' => [['produtoId' => 1, 'quantidade' => -1]]])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'VALIDACAO_FALHOU')
            ->assertJsonPath('erro.detalhes.0.campo', 'itens.0.quantidade');
    }

    public function test_pedido_sem_itens_retorna_422(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir(['itens' => []])
            ->assertStatus(422)
            ->assertJsonPath('erro.detalhes.0.campo', 'itens');
    }

    // ---------- regras de negócio ----------

    public function test_t15_produto_inexistente_retorna_404_e_nao_grava_nada(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir(['itens' => [['produtoId' => 99999, 'quantidade' => 1]]])
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'PRODUTO_NAO_ENCONTRADO');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_produto_fora_do_cardapio_da_unidade_retorna_404(): void
    {
        $this->como('cliente@raizes.test');

        // Café da manhã completo (produto 6) não é servido na unidade reduzida (3).
        $this->pedir(['unidadeId' => 3, 'itens' => [['produtoId' => 6, 'quantidade' => 1]]])
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'PRODUTO_NAO_ENCONTRADO');
    }

    public function test_item_sazonal_fora_da_vigencia_nao_pode_ser_pedido(): void
    {
        Carbon::setTestNow('2026-12-12 12:00:00');
        $this->como('cliente@raizes.test');

        $this->pedir(['itens' => [['produtoId' => 7, 'quantidade' => 1]]]) // Canjica
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'PRODUTO_NAO_ENCONTRADO');
    }

    public function test_item_sazonal_dentro_da_vigencia_pode_ser_pedido(): void
    {
        Carbon::setTestNow('2026-06-15 12:00:00');
        $this->como('cliente@raizes.test');

        $this->pedir(['itens' => [['produtoId' => 7, 'quantidade' => 1]]])
            ->assertStatus(201)
            ->assertJsonPath('total', 10);
    }

    public function test_unidade_inexistente_retorna_404(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir(['unidadeId' => 999])
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'UNIDADE_NAO_ENCONTRADA');
    }

    public function test_t16_estoque_insuficiente_retorna_409_e_nenhum_pedido_e_gravado(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir(['itens' => [['produtoId' => 1, 'quantidade' => 101]]])
            ->assertStatus(409)
            ->assertJsonPath('erro.codigo', 'ESTOQUE_INSUFICIENTE')
            ->assertJsonPath('erro.detalhes.0.campo', 'itens.0.quantidade')
            ->assertJsonPath('erro.detalhes.0.mensagem', 'Saldo disponível: 100');

        $this->assertDatabaseCount('pedidos', 0);
        $this->assertDatabaseCount('itens_pedido', 0);
        $this->assertSame(100, $this->saldo());
    }

    public function test_falha_no_segundo_item_desfaz_a_baixa_do_primeiro(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir(['itens' => [
            ['produtoId' => 1, 'quantidade' => 2],
            ['produtoId' => 2, 'quantidade' => 999],
        ]])->assertStatus(409)->assertJsonPath('erro.detalhes.0.campo', 'itens.1.quantidade');

        $this->assertSame(100, $this->saldo(1, 1)); // transação revertida por inteiro
        $this->assertDatabaseCount('pedidos', 0);
        $this->assertDatabaseCount('movimentos_estoque', 0);
    }

    public function test_linhas_repetidas_do_mesmo_produto_sao_somadas(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir(['itens' => [
            ['produtoId' => 1, 'quantidade' => 1],
            ['produtoId' => 1, 'quantidade' => 2],
        ]])
            ->assertStatus(201)
            ->assertJsonCount(1, 'itens')
            ->assertJsonPath('itens.0.quantidade', 3)
            ->assertJsonPath('total', 37.5);
    }

    public function test_usa_o_preco_da_unidade_e_nao_o_preco_base(): void
    {
        $this->como('cliente@raizes.test');

        // Unidade de São Paulo (3) pratica preço 10% maior: 12,50 -> 13,75.
        $this->pedir(['unidadeId' => 3, 'itens' => [['produtoId' => 1, 'quantidade' => 1]]])
            ->assertStatus(201)
            ->assertJsonPath('total', 13.75);
    }

    public function test_preco_fica_congelado_depois_de_mudar_o_cardapio(): void
    {
        $this->como('cliente@raizes.test');
        $id = $this->pedir()->assertStatus(201)->json('id');

        ItemCardapio::where('unidade_id', 1)->where('produto_id', 1)->update(['preco_unidade' => 99]);

        $this->getJson("/api/v1/pedidos/{$id}")
            ->assertOk()
            ->assertJsonPath('itens.0.precoUnitario', 12.5)
            ->assertJsonPath('total', 25);
    }

    // ---------- perfis ----------

    public function test_pedido_sem_token_retorna_401(): void
    {
        $this->pedir()->assertStatus(401)->assertJsonPath('erro.codigo', 'NAO_AUTENTICADO');
    }

    public function test_cozinha_nao_cria_pedido(): void
    {
        $this->como('cozinha@raizes.test');

        $this->pedir()->assertStatus(403)->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');
    }

    public function test_atendente_registra_pedido_da_propria_unidade_para_um_cliente(): void
    {
        $this->como('atendente@raizes.test');
        $clienteId = Usuario::where('email', 'cliente@raizes.test')->value('id');

        $this->pedir(['canalPedido' => 'BALCAO', 'clienteId' => $clienteId])
            ->assertStatus(201)
            ->assertJsonPath('canalPedido', 'BALCAO')
            ->assertJsonPath('clienteId', $clienteId);
    }

    public function test_atendente_nao_registra_pedido_de_outra_unidade(): void
    {
        $this->como('atendente@raizes.test');

        $this->pedir(['unidadeId' => 2])
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_gerente_registra_pedido_de_balcao_sem_cliente(): void
    {
        $this->como('gerente@raizes.test');

        $this->pedir(['canalPedido' => 'BALCAO'])
            ->assertStatus(201)
            ->assertJsonPath('clienteId', null);
    }

    // ---------- idempotência ----------

    public function test_mesma_chave_devolve_o_mesmo_pedido_sem_duplicar(): void
    {
        $this->como('cliente@raizes.test');
        $cab = ['Idempotency-Key' => 'pedido-teste-001'];

        $primeiro = $this->pedir([], $cab)->assertStatus(201)->assertHeader('Idempotency-Key', 'pedido-teste-001');
        $segundo = $this->pedir([], $cab)->assertStatus(200)->assertHeader('Idempotency-Key', 'pedido-teste-001');

        $this->assertSame($primeiro->json('id'), $segundo->json('id'));
        $this->assertDatabaseCount('pedidos', 1);
        $this->assertSame(98, $this->saldo()); // o estoque só foi baixado uma vez
    }

    public function test_sem_chave_o_sistema_gera_uma_e_devolve_no_cabecalho(): void
    {
        $this->como('cliente@raizes.test');

        $resposta = $this->pedir()->assertStatus(201);

        $this->assertNotEmpty($resposta->headers->get('Idempotency-Key'));
    }

    public function test_pessoas_diferentes_podem_usar_a_mesma_chave(): void
    {
        $cab = ['Idempotency-Key' => 'chave-comum'];

        $this->como('cliente@raizes.test');
        $this->pedir([], $cab)->assertStatus(201);

        $this->como('cliente2@raizes.test');
        $this->pedir([], $cab)->assertStatus(201);

        $this->assertDatabaseCount('pedidos', 2);
    }

    public function test_chave_com_formato_invalido_retorna_422(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir([], ['Idempotency-Key' => 'chave com espaço'])
            ->assertStatus(422)
            ->assertJsonPath('erro.detalhes.0.campo', 'Idempotency-Key');
    }

    // ---------- consulta de um pedido ----------

    public function test_dono_consulta_o_proprio_pedido(): void
    {
        $this->como('cliente@raizes.test');
        $id = $this->pedir()->assertStatus(201)->json('id');

        $this->getJson("/api/v1/pedidos/{$id}")
            ->assertOk()
            ->assertJsonPath('id', $id)
            ->assertJsonPath('pagamento.status', 'APROVADO');
    }

    public function test_outro_cliente_nao_consulta_pedido_alheio(): void
    {
        $this->como('cliente@raizes.test');
        $id = $this->pedir()->json('id');

        $this->como('cliente2@raizes.test');
        $this->getJson("/api/v1/pedidos/{$id}")
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');
    }

    public function test_equipe_da_unidade_e_gerente_consultam_o_pedido(): void
    {
        $this->como('cliente@raizes.test');
        $id = $this->pedir()->json('id');

        foreach (['atendente@raizes.test', 'cozinha@raizes.test', 'gerente@raizes.test'] as $email) {
            $this->como($email);
            $this->getJson("/api/v1/pedidos/{$id}")->assertOk();
        }
    }

    public function test_equipe_de_outra_unidade_nao_consulta_o_pedido(): void
    {
        $this->como('cliente@raizes.test');
        $id = $this->pedir()->json('id');

        $atendente = Usuario::where('email', 'atendente@raizes.test')->first();
        $atendente->unidade_id = 2;
        $atendente->save();

        Sanctum::actingAs($atendente->fresh());
        $this->getJson("/api/v1/pedidos/{$id}")->assertStatus(403);
    }

    public function test_pedido_inexistente_retorna_404(): void
    {
        $this->como('gerente@raizes.test');

        $this->getJson('/api/v1/pedidos/99999')
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'PEDIDO_NAO_ENCONTRADO');
    }

    public function test_pedido_criado_fica_persistido_com_canal_e_itens(): void
    {
        $this->como('cliente@raizes.test');
        $id = $this->pedir(['canalPedido' => 'PICKUP'])->json('id');

        $pedido = Pedido::with('itens')->find($id);

        $this->assertSame('PICKUP', $pedido->canal_pedido->value);
        $this->assertCount(1, $pedido->itens);
        $this->assertDatabaseHas('pagamentos', ['pedido_id' => $id, 'status' => 'APROVADO']);
    }
}
