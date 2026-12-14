<?php

namespace Tests\Feature;

use App\Domain\Models\Estoque;
use App\Domain\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EstoqueTest extends TestCase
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

    private function saldo(int $unidadeId = 1, int $produtoId = 1): int
    {
        return (int) Estoque::where('unidade_id', $unidadeId)->where('produto_id', $produtoId)->value('quantidade');
    }

    private function mover(array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/v1/estoque/movimentos', array_merge([
            'unidadeId' => 1,
            'produtoId' => 1,
            'tipo' => 'ENTRADA',
            'quantidade' => 50,
            'motivo' => 'Reposição semanal',
        ], $extra));
    }

    // ---------- movimentos ----------

    public function test_t08_entrada_de_estoque_retorna_201_com_saldo_coerente(): void
    {
        $this->como('gerente@raizes.test');

        $this->mover()
            ->assertStatus(201)
            ->assertJsonPath('tipo', 'ENTRADA')
            ->assertJsonPath('quantidade', 50)
            ->assertJsonPath('saldoApos', 150)
            ->assertJsonPath('unidadeId', 1)
            ->assertJsonPath('produtoId', 1);

        $this->assertSame(150, $this->saldo());
        $this->assertDatabaseHas('movimentos_estoque', ['tipo' => 'ENTRADA', 'quantidade' => 50, 'usuario_id' => 1]);
        $this->assertDatabaseHas('auditorias', ['acao' => 'estoque.movimentado', 'entidade' => 'estoques']);
    }

    public function test_saida_reduz_o_saldo(): void
    {
        $this->como('gerente@raizes.test');

        $this->mover(['tipo' => 'SAIDA', 'quantidade' => 30, 'motivo' => 'Perda por validade'])
            ->assertStatus(201)
            ->assertJsonPath('saldoApos', 70);

        $this->assertSame(70, $this->saldo());
    }

    public function test_saida_exata_pode_zerar_o_saldo(): void
    {
        $this->como('gerente@raizes.test');

        $this->mover(['tipo' => 'SAIDA', 'quantidade' => 100])
            ->assertStatus(201)
            ->assertJsonPath('saldoApos', 0);
    }

    public function test_saida_maior_que_o_saldo_retorna_409_e_nao_altera_nada(): void
    {
        $this->como('gerente@raizes.test');

        $this->mover(['tipo' => 'SAIDA', 'quantidade' => 101])
            ->assertStatus(409)
            ->assertJsonPath('erro.codigo', 'SALDO_INSUFICIENTE');

        $this->assertSame(100, $this->saldo());
        $this->assertDatabaseCount('movimentos_estoque', 0);
    }

    public function test_duas_saidas_seguidas_nao_deixam_o_saldo_negativo(): void
    {
        $this->como('gerente@raizes.test');

        $this->mover(['tipo' => 'SAIDA', 'quantidade' => 60])->assertStatus(201);
        $this->mover(['tipo' => 'SAIDA', 'quantidade' => 60])
            ->assertStatus(409)
            ->assertJsonPath('erro.codigo', 'SALDO_INSUFICIENTE');

        $this->assertSame(40, $this->saldo());
    }

    public function test_ajuste_define_o_saldo_contado(): void
    {
        $this->como('gerente@raizes.test');

        $this->mover(['tipo' => 'AJUSTE', 'quantidade' => 40, 'motivo' => 'Contagem física'])
            ->assertStatus(201)
            ->assertJsonPath('tipo', 'AJUSTE')
            ->assertJsonPath('saldoApos', 40);

        $this->assertSame(40, $this->saldo());
    }

    public function test_ajuste_sem_motivo_retorna_422(): void
    {
        $this->como('gerente@raizes.test');

        $this->mover(['tipo' => 'AJUSTE', 'quantidade' => 40, 'motivo' => null])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'VALIDACAO_FALHOU')
            ->assertJsonPath('erro.detalhes.0.campo', 'motivo');
    }

    public function test_quantidade_negativa_retorna_422(): void
    {
        $this->como('gerente@raizes.test');

        $this->mover(['quantidade' => -5])
            ->assertStatus(422)
            ->assertJsonPath('erro.detalhes.0.campo', 'quantidade');
    }

    public function test_entrada_com_quantidade_zero_retorna_422(): void
    {
        $this->como('gerente@raizes.test');

        $this->mover(['quantidade' => 0])
            ->assertStatus(422)
            ->assertJsonPath('erro.detalhes.0.campo', 'quantidade');
    }

    public function test_tipo_invalido_retorna_422(): void
    {
        $this->como('gerente@raizes.test');

        $this->mover(['tipo' => 'ESTORNO'])
            ->assertStatus(422)
            ->assertJsonPath('erro.detalhes.0.campo', 'tipo');
    }

    public function test_unidade_inexistente_retorna_404(): void
    {
        $this->como('gerente@raizes.test');

        $this->mover(['unidadeId' => 999])
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'UNIDADE_NAO_ENCONTRADA');
    }

    public function test_produto_inexistente_retorna_404(): void
    {
        $this->como('gerente@raizes.test');

        $this->mover(['produtoId' => 999])
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'PRODUTO_NAO_ENCONTRADO');
    }

    public function test_produto_fora_do_estoque_da_unidade_retorna_404(): void
    {
        $this->como('gerente@raizes.test');

        // Café da manhã completo (produto 6) não é servido na unidade reduzida (3).
        $this->mover(['unidadeId' => 3, 'produtoId' => 6])
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'ESTOQUE_NAO_ENCONTRADO');
    }

    public function test_t12_cliente_nao_movimenta_estoque(): void
    {
        $this->como('cliente@raizes.test');

        $this->mover()
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');
    }

    public function test_atendente_nao_movimenta_estoque(): void
    {
        $this->como('atendente@raizes.test');

        $this->mover()->assertStatus(403);
        $this->assertSame(100, $this->saldo());
    }

    public function test_movimento_sem_token_retorna_401(): void
    {
        $this->mover()
            ->assertStatus(401)
            ->assertJsonPath('erro.codigo', 'NAO_AUTENTICADO');
    }

    // ---------- consulta ----------

    public function test_gerente_consulta_o_estoque_de_uma_unidade(): void
    {
        $this->como('gerente@raizes.test');

        $this->getJson('/api/v1/estoque?unidadeId=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 8)
            ->assertJsonStructure(['data' => [['produtoId', 'nome', 'categoria', 'quantidade', 'estoqueMinimo', 'abaixoDoMinimo']]]);
    }

    public function test_gerente_sem_unidade_retorna_422(): void
    {
        $this->como('gerente@raizes.test');

        $this->getJson('/api/v1/estoque')
            ->assertStatus(422)
            ->assertJsonPath('erro.detalhes.0.campo', 'unidadeId');
    }

    public function test_atendente_consulta_a_propria_unidade_sem_informar_o_id(): void
    {
        $this->como('atendente@raizes.test');

        $this->getJson('/api/v1/estoque')
            ->assertOk()
            ->assertJsonPath('meta.total', 8);
    }

    public function test_atendente_nao_consulta_outra_unidade(): void
    {
        $this->como('atendente@raizes.test');

        $this->getJson('/api/v1/estoque?unidadeId=2')
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');
    }

    public function test_cozinha_e_cliente_nao_consultam_estoque(): void
    {
        $this->como('cozinha@raizes.test');
        $this->getJson('/api/v1/estoque?unidadeId=1')->assertStatus(403);

        $this->como('cliente@raizes.test');
        $this->getJson('/api/v1/estoque?unidadeId=1')->assertStatus(403);
    }

    public function test_filtra_itens_abaixo_do_minimo(): void
    {
        $this->como('gerente@raizes.test');
        $this->mover(['tipo' => 'SAIDA', 'quantidade' => 95])->assertStatus(201); // saldo 5, mínimo 10

        $this->getJson('/api/v1/estoque?unidadeId=1&abaixoDoMinimo=true')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.produtoId', 1)
            ->assertJsonPath('data.0.quantidade', 5)
            ->assertJsonPath('data.0.abaixoDoMinimo', true);
    }

    public function test_consulta_de_unidade_inexistente_retorna_404(): void
    {
        $this->como('gerente@raizes.test');

        $this->getJson('/api/v1/estoque?unidadeId=999')
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'UNIDADE_NAO_ENCONTRADA');
    }
}
