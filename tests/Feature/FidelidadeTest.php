<?php

namespace Tests\Feature;

use App\Domain\Models\ContaFidelidade;
use App\Domain\Models\Estoque;
use App\Domain\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Programa de fidelidade: acúmulo, saldo, histórico, resgate e consentimento (RN07). */
class FidelidadeTest extends TestCase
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

    private function idDe(string $email): int
    {
        return (int) Usuario::where('email', $email)->value('id');
    }

    private function saldoDe(string $email): int
    {
        return (int) ContaFidelidade::where('usuario_id', $this->idDe($email))->value('saldo_pontos');
    }

    private function darPontos(string $email, int $pontos): void
    {
        ContaFidelidade::where('usuario_id', $this->idDe($email))->update(['saldo_pontos' => $pontos]);
    }

    /** @param array<string, mixed> $extra @param array<string, string> $cab */
    private function pedir(array $extra = [], array $cab = []): TestResponse
    {
        return $this->postJson('/api/v1/pedidos', array_merge([
            'canalPedido' => 'APP',
            'unidadeId' => 1,
            'itens' => [['produtoId' => 1, 'quantidade' => 2]], // 2 x R$ 12,50 = R$ 25,00
            'formaPagamento' => 'MOCK',
        ], $extra), $cab);
    }

    // ---------- acúmulo ----------

    public function test_t09_saldo_de_fidelidade_apos_pedido_aprovado(): void
    {
        $this->como('cliente@raizes.test');
        $this->pedir()->assertStatus(201);

        $this->getJson('/api/v1/fidelidade/saldo')
            ->assertOk()
            ->assertJsonPath('clienteId', $this->idDe('cliente@raizes.test'))
            ->assertJsonPath('saldoPontos', 25)
            ->assertJsonPath('consentimentoFidelidade', true);
    }

    public function test_saldo_inicial_e_zero(): void
    {
        $this->como('cliente@raizes.test');

        $this->getJson('/api/v1/fidelidade/saldo')->assertOk()->assertJsonPath('saldoPontos', 0);
    }

    public function test_pontos_sao_a_parte_inteira_do_valor_pago(): void
    {
        $this->como('cliente@raizes.test');

        // Unidade 3 cobra 10% a mais: 12,50 -> 13,75, o que gera 13 pontos.
        $this->pedir(['unidadeId' => 3, 'itens' => [['produtoId' => 1, 'quantidade' => 1]]])->assertStatus(201);

        $this->assertSame(13, $this->saldoDe('cliente@raizes.test'));
    }

    public function test_pagamento_recusado_nao_gera_pontos(): void
    {
        $this->como('cliente@raizes.test');
        $this->pedir([], ['X-Mock-Pagamento' => 'RECUSADO'])->assertStatus(201);

        $this->assertSame(0, $this->saldoDe('cliente@raizes.test'));
        $this->assertDatabaseCount('movimentos_pontos', 0);
    }

    public function test_pontos_so_entram_quando_o_pagamento_pendente_e_aprovado(): void
    {
        $this->como('cliente@raizes.test');
        $id = $this->pedir([], ['X-Mock-Pagamento' => 'TIMEOUT'])->assertStatus(201)->json('id');
        $this->assertSame(0, $this->saldoDe('cliente@raizes.test'));

        $this->postJson("/api/v1/pedidos/{$id}/pagamentos", ['formaPagamento' => 'MOCK'])->assertOk();

        $this->assertSame(25, $this->saldoDe('cliente@raizes.test'));
    }

    public function test_cliente_sem_consentimento_nao_acumula_pontos(): void
    {
        $this->como('cliente2@raizes.test');
        $this->pedir()->assertStatus(201);

        $this->assertDatabaseCount('movimentos_pontos', 0);
    }

    public function test_revogar_o_consentimento_interrompe_o_acumulo(): void
    {
        $this->como('cliente@raizes.test');
        $this->pedir()->assertStatus(201);
        $this->assertSame(25, $this->saldoDe('cliente@raizes.test'));

        $this->patchJson('/api/v1/usuarios/me/consentimento', [
            'consentimentoFidelidade' => false,
            'versaoTermo' => 'v1.0',
        ])->assertOk();

        $this->pedir()->assertStatus(201);
        $this->assertSame(25, $this->saldoDe('cliente@raizes.test')); // continua 25
    }

    // ---------- saldo: consentimento e permissões ----------

    public function test_t18_saldo_sem_consentimento_retorna_403(): void
    {
        $this->como('cliente2@raizes.test');

        $this->getJson('/api/v1/fidelidade/saldo')
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'CONSENTIMENTO_AUSENTE');
    }

    public function test_depois_de_revogar_o_consentimento_o_saldo_fica_bloqueado(): void
    {
        $this->como('cliente@raizes.test');
        $this->patchJson('/api/v1/usuarios/me/consentimento', [
            'consentimentoFidelidade' => false,
            'versaoTermo' => 'v1.0',
        ])->assertOk();

        $this->getJson('/api/v1/fidelidade/saldo')
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'CONSENTIMENTO_AUSENTE');
        $this->getJson('/api/v1/fidelidade/historico')->assertStatus(403);
    }

    public function test_saldo_sem_token_retorna_401(): void
    {
        $this->getJson('/api/v1/fidelidade/saldo')->assertStatus(401)->assertJsonPath('erro.codigo', 'NAO_AUTENTICADO');
    }

    public function test_atendente_e_cozinha_nao_acessam_fidelidade(): void
    {
        foreach (['atendente@raizes.test', 'cozinha@raizes.test'] as $email) {
            $this->como($email);
            $this->getJson('/api/v1/fidelidade/saldo')->assertStatus(403)->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');
        }
    }

    public function test_cliente_nao_consulta_o_saldo_de_outro_cliente(): void
    {
        $this->darPontos('cliente@raizes.test', 70);
        $this->como('cliente@raizes.test');

        // O clienteId enviado é ignorado: o titular é sempre quem está logado.
        $this->getJson('/api/v1/fidelidade/saldo?clienteId=' . $this->idDe('cliente2@raizes.test'))
            ->assertOk()
            ->assertJsonPath('clienteId', $this->idDe('cliente@raizes.test'))
            ->assertJsonPath('saldoPontos', 70);
    }

    public function test_gerente_consulta_o_saldo_de_um_cliente_e_a_consulta_e_auditada(): void
    {
        $this->darPontos('cliente@raizes.test', 240);
        $this->como('gerente@raizes.test');

        $this->getJson('/api/v1/fidelidade/saldo?clienteId=' . $this->idDe('cliente@raizes.test'))
            ->assertOk()
            ->assertJsonPath('saldoPontos', 240);

        $this->assertDatabaseHas('auditorias', ['acao' => 'fidelidade.consultada']);
    }

    public function test_gerente_sem_clienteId_retorna_422(): void
    {
        $this->como('gerente@raizes.test');

        $this->getJson('/api/v1/fidelidade/saldo')
            ->assertStatus(422)
            ->assertJsonPath('erro.detalhes.0.campo', 'clienteId');
    }

    public function test_gerente_com_cliente_inexistente_ou_que_nao_e_cliente_retorna_404(): void
    {
        $this->como('gerente@raizes.test');

        $this->getJson('/api/v1/fidelidade/saldo?clienteId=99999')
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'CLIENTE_NAO_ENCONTRADO');

        $this->getJson('/api/v1/fidelidade/saldo?clienteId=' . $this->idDe('atendente@raizes.test'))
            ->assertStatus(404);
    }

    public function test_gerente_nao_ve_pontos_de_cliente_sem_consentimento(): void
    {
        $this->como('gerente@raizes.test');

        $this->getJson('/api/v1/fidelidade/saldo?clienteId=' . $this->idDe('cliente2@raizes.test'))
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'CONSENTIMENTO_AUSENTE');
    }

    // ---------- histórico ----------

    public function test_historico_lista_os_movimentos_do_mais_recente_para_o_mais_antigo(): void
    {
        $this->como('cliente@raizes.test');
        $primeiro = $this->pedir()->json('id');
        $segundo = $this->pedir(['itens' => [['produtoId' => 1, 'quantidade' => 1]]])->json('id');

        $this->getJson('/api/v1/fidelidade/historico')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.pedidoId', $segundo)
            ->assertJsonPath('data.0.tipo', 'ACUMULO')
            ->assertJsonPath('data.0.pontos', 12)
            ->assertJsonPath('data.0.saldoApos', 37)
            ->assertJsonPath('data.1.pedidoId', $primeiro)
            ->assertJsonStructure(['data' => [['id', 'tipo', 'pontos', 'saldoApos', 'pedidoId', 'criadoEm']], 'meta' => ['page', 'limit', 'total']]);
    }

    public function test_historico_respeita_a_paginacao(): void
    {
        $this->como('cliente@raizes.test');
        $this->pedir();
        $this->pedir();
        $this->pedir();

        $this->getJson('/api/v1/fidelidade/historico?limit=2&page=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonCount(1, 'data');
    }

    // ---------- resgate ----------

    public function test_resgate_de_pontos_gera_desconto_e_pontos_sao_calculados_sobre_o_valor_pago(): void
    {
        $this->darPontos('cliente@raizes.test', 250);
        $this->como('cliente@raizes.test');

        $this->pedir(['resgatarPontos' => 100])
            ->assertStatus(201)
            ->assertJsonPath('subtotal', 25)
            ->assertJsonPath('desconto', 5)
            ->assertJsonPath('total', 20)
            ->assertJsonPath('pagamento.valor', 20);

        // 250 - 100 resgatados + 20 ganhos (R$ 20,00 pagos)
        $this->assertSame(170, $this->saldoDe('cliente@raizes.test'));
        $this->assertDatabaseHas('movimentos_pontos', ['tipo' => 'RESGATE', 'pontos' => -100]);
        $this->assertDatabaseHas('movimentos_pontos', ['tipo' => 'ACUMULO', 'pontos' => 20]);
    }

    public function test_resgate_zero_e_ignorado(): void
    {
        $this->como('cliente@raizes.test');

        $this->pedir(['resgatarPontos' => 0])->assertStatus(201)->assertJsonPath('desconto', 0)->assertJsonPath('total', 25);
    }

    public function test_resgate_com_saldo_insuficiente_retorna_409_e_nada_e_gravado(): void
    {
        $this->darPontos('cliente@raizes.test', 50);
        $this->como('cliente@raizes.test');

        $this->pedir(['resgatarPontos' => 100])
            ->assertStatus(409)
            ->assertJsonPath('erro.codigo', 'SALDO_PONTOS_INSUFICIENTE')
            ->assertJsonPath('erro.detalhes.0.campo', 'resgatarPontos')
            ->assertJsonPath('erro.detalhes.0.mensagem', 'Saldo disponível: 50 pontos');

        $this->assertDatabaseCount('pedidos', 0);
        $this->assertSame(50, $this->saldoDe('cliente@raizes.test'));
        $this->assertSame(100, (int) Estoque::where('unidade_id', 1)->where('produto_id', 1)->value('quantidade'));
    }

    public function test_resgate_fora_do_multiplo_de_100_retorna_422(): void
    {
        $this->darPontos('cliente@raizes.test', 250);
        $this->como('cliente@raizes.test');

        $this->pedir(['resgatarPontos' => 50])
            ->assertStatus(422)
            ->assertJsonPath('erro.detalhes.0.campo', 'resgatarPontos');
    }

    public function test_resgate_sem_consentimento_retorna_403(): void
    {
        $this->como('cliente2@raizes.test');

        $this->pedir(['resgatarPontos' => 100])
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'CONSENTIMENTO_AUSENTE');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_resgate_maior_que_o_valor_do_pedido_retorna_422(): void
    {
        $this->darPontos('cliente@raizes.test', 500);
        $this->como('cliente@raizes.test');

        // 300 pontos = R$ 15,00 de desconto, mas o pedido vale R$ 12,50.
        $this->pedir(['resgatarPontos' => 300, 'itens' => [['produtoId' => 1, 'quantidade' => 1]]])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'RESGATE_ACIMA_DO_PEDIDO');

        $this->assertDatabaseCount('pedidos', 0);
        $this->assertSame(500, $this->saldoDe('cliente@raizes.test'));
    }

    public function test_pagamento_recusado_devolve_os_pontos_resgatados(): void
    {
        $this->darPontos('cliente@raizes.test', 250);
        $this->como('cliente@raizes.test');

        $this->pedir(['resgatarPontos' => 100], ['X-Mock-Pagamento' => 'RECUSADO'])
            ->assertStatus(201)
            ->assertJsonPath('status', 'CANCELADO');

        $this->assertSame(250, $this->saldoDe('cliente@raizes.test'));
        $this->assertDatabaseHas('movimentos_pontos', ['tipo' => 'ESTORNO', 'pontos' => 100]);
    }

    public function test_cancelar_pedido_pago_devolve_o_resgate_e_retira_os_pontos_ganhos(): void
    {
        $this->darPontos('cliente@raizes.test', 250);
        $this->como('cliente@raizes.test');
        $id = $this->pedir(['resgatarPontos' => 100])->assertStatus(201)->json('id');
        $this->assertSame(170, $this->saldoDe('cliente@raizes.test'));

        $this->como('gerente@raizes.test');
        $this->postJson("/api/v1/pedidos/{$id}/cancelar", ['motivo' => 'Erro no pedido'])->assertOk();

        $this->assertSame(250, $this->saldoDe('cliente@raizes.test'));
    }

    public function test_cancelar_pedido_sem_pontos_nao_cria_movimento_de_estorno(): void
    {
        $this->como('cliente2@raizes.test');
        $id = $this->pedir([], ['X-Mock-Pagamento' => 'TIMEOUT'])->json('id');

        $this->postJson("/api/v1/pedidos/{$id}/cancelar", ['motivo' => 'Desistência'])->assertOk();

        $this->assertDatabaseCount('movimentos_pontos', 0);
    }

    public function test_repetir_a_mesma_chave_nao_resgata_pontos_duas_vezes(): void
    {
        $this->darPontos('cliente@raizes.test', 250);
        $this->como('cliente@raizes.test');
        $cab = ['Idempotency-Key' => 'resgate-001'];

        $this->pedir(['resgatarPontos' => 100], $cab)->assertStatus(201);
        $this->pedir(['resgatarPontos' => 100], $cab)->assertStatus(200);

        $this->assertSame(170, $this->saldoDe('cliente@raizes.test'));
    }

    public function test_atendente_resgata_pontos_de_um_cliente_informado(): void
    {
        $this->darPontos('cliente@raizes.test', 250);
        $this->como('atendente@raizes.test');

        $this->pedir(['canalPedido' => 'BALCAO', 'clienteId' => $this->idDe('cliente@raizes.test'), 'resgatarPontos' => 100])
            ->assertStatus(201)
            ->assertJsonPath('desconto', 5);

        $this->assertSame(170, $this->saldoDe('cliente@raizes.test'));
    }

    public function test_resgate_sem_cliente_identificado_retorna_422(): void
    {
        $this->como('atendente@raizes.test');

        $this->pedir(['canalPedido' => 'BALCAO', 'resgatarPontos' => 100])
            ->assertStatus(422)
            ->assertJsonPath('erro.detalhes.0.campo', 'resgatarPontos');
    }
}
