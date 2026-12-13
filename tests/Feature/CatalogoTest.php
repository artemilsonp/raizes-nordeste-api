<?php

namespace Tests\Feature;

use App\Domain\Models\Estoque;
use App\Domain\Models\Produto;
use App\Domain\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatalogoTest extends TestCase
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

    // ---------- consulta pública ----------

    public function test_lista_unidades_sem_token_com_paginacao(): void
    {
        $this->getJson('/api/v1/unidades?page=1&limit=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.page', 1)
            ->assertJsonPath('meta.limit', 2)
            ->assertJsonPath('meta.total', 3);
    }

    public function test_filtra_unidades_por_regiao(): void
    {
        $this->getJson('/api/v1/unidades?regiao=Sudeste')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.uf', 'SP')
            ->assertJsonPath('data.0.formato', 'REDUZIDA');
    }

    public function test_limit_invalido_retorna_422_no_formato_padrao(): void
    {
        $this->getJson('/api/v1/unidades?limit=500')
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'VALIDACAO_FALHOU')
            ->assertJsonPath('erro.detalhes.0.campo', 'limit');
    }

    public function test_cardapio_fora_da_vigencia_nao_exibe_itens_sazonais(): void
    {
        Carbon::setTestNow('2026-12-12 12:00:00');

        $resposta = $this->getJson('/api/v1/unidades/1/cardapio')->assertOk();

        $nomes = collect($resposta->json('data'))->pluck('nome');
        $this->assertFalse($nomes->contains('Canjica'));
        $this->assertTrue($nomes->contains('Tapioca de queijo coalho'));
    }

    public function test_cardapio_na_vigencia_exibe_itens_sazonais(): void
    {
        Carbon::setTestNow('2026-06-15 12:00:00');

        $nomes = collect($this->getJson('/api/v1/unidades/1/cardapio')->assertOk()->json('data'))->pluck('nome');

        $this->assertTrue($nomes->contains('Canjica'));
        $this->assertTrue($nomes->contains('Pamonha'));
    }

    public function test_cardapio_filtra_por_categoria(): void
    {
        $this->getJson('/api/v1/unidades/1/cardapio?categoria=TAPIOCA')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.categoria', 'TAPIOCA');
    }

    public function test_cardapio_de_unidade_inexistente_retorna_404(): void
    {
        $this->getJson('/api/v1/unidades/999/cardapio')
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'UNIDADE_NAO_ENCONTRADA');
    }

    public function test_lista_e_detalha_produtos(): void
    {
        $this->getJson('/api/v1/produtos?limit=3')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 8);

        $this->getJson('/api/v1/produtos/1')
            ->assertOk()
            ->assertJsonPath('nome', 'Tapioca de queijo coalho')
            ->assertJsonPath('precoBase', 12.5);
    }

    public function test_filtra_produtos_sazonais(): void
    {
        $this->getJson('/api/v1/produtos?sazonal=true')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_produto_inexistente_retorna_404(): void
    {
        $this->getJson('/api/v1/produtos/999')
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'PRODUTO_NAO_ENCONTRADO');
    }

    // ---------- administração (GERENTE) ----------

    public function test_sem_token_nao_cria_produto(): void
    {
        $this->postJson('/api/v1/produtos', ['nome' => 'X'])
            ->assertStatus(401)
            ->assertJsonPath('erro.codigo', 'NAO_AUTENTICADO');
    }

    public function test_cliente_nao_cria_produto(): void
    {
        $this->como('cliente@raizes.test');

        $this->postJson('/api/v1/produtos', ['nome' => 'Beiju', 'categoria' => 'TAPIOCA', 'precoBase' => 10])
            ->assertStatus(403)
            ->assertJsonPath('erro.codigo', 'SEM_PERMISSAO');
    }

    public function test_gerente_cria_produto_e_gera_auditoria(): void
    {
        $this->como('gerente@raizes.test');

        $this->postJson('/api/v1/produtos', [
            'nome' => 'Beiju de coco',
            'categoria' => 'tapioca',
            'precoBase' => 11.5,
        ])
            ->assertStatus(201)
            ->assertJsonPath('categoria', 'TAPIOCA')
            ->assertJsonPath('precoBase', 11.5)
            ->assertJsonPath('ativo', true);

        $this->assertDatabaseHas('produtos', ['nome' => 'Beiju de coco']);
        $this->assertDatabaseHas('auditorias', ['acao' => 'produto.criado', 'entidade' => 'produtos']);
    }

    public function test_preco_invalido_retorna_422(): void
    {
        $this->como('gerente@raizes.test');

        $this->postJson('/api/v1/produtos', ['nome' => 'Beiju', 'categoria' => 'TAPIOCA', 'precoBase' => -3])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'VALIDACAO_FALHOU')
            ->assertJsonPath('erro.detalhes.0.campo', 'precoBase');
    }

    public function test_gerente_atualiza_preco_do_produto(): void
    {
        $this->como('gerente@raizes.test');

        $this->putJson('/api/v1/produtos/1', ['precoBase' => 13])
            ->assertOk()
            ->assertJsonPath('precoBase', 13)
            ->assertJsonPath('nome', 'Tapioca de queijo coalho');

        $this->assertDatabaseHas('auditorias', ['acao' => 'produto.atualizado', 'entidade_id' => 1]);
    }

    public function test_excluir_produto_e_logico_e_some_da_consulta_publica(): void
    {
        $this->como('gerente@raizes.test');

        $this->deleteJson('/api/v1/produtos/1')->assertStatus(204);

        $this->assertDatabaseHas('produtos', ['id' => 1, 'ativo' => false]); // linha preservada
        $this->getJson('/api/v1/produtos/1')->assertStatus(404);
        $this->getJson('/api/v1/produtos')->assertJsonPath('meta.total', 7);
        $this->assertDatabaseHas('auditorias', ['acao' => 'produto.desativado', 'entidade_id' => 1]);
    }

    public function test_produto_desativado_some_do_cardapio(): void
    {
        $this->como('gerente@raizes.test');
        $this->deleteJson('/api/v1/produtos/1')->assertStatus(204);

        $ids = collect($this->getJson('/api/v1/unidades/1/cardapio')->json('data'))->pluck('produtoId');

        $this->assertFalse($ids->contains(1));
    }

    public function test_gerente_cria_unidade(): void
    {
        $this->como('gerente@raizes.test');

        $this->postJson('/api/v1/unidades', [
            'nome' => 'Raízes Aldeota',
            'cidade' => 'Fortaleza',
            'uf' => 'ce',
            'regiao' => 'Nordeste',
            'formato' => 'COMPLETA',
        ])
            ->assertStatus(201)
            ->assertJsonPath('uf', 'CE')
            ->assertJsonPath('ativa', true);

        $this->getJson('/api/v1/unidades')->assertJsonPath('meta.total', 4);
    }

    public function test_unidade_com_formato_invalido_retorna_422(): void
    {
        $this->como('gerente@raizes.test');

        $this->postJson('/api/v1/unidades', [
            'nome' => 'Raízes Aldeota',
            'cidade' => 'Fortaleza',
            'uf' => 'CE',
            'regiao' => 'Nordeste',
            'formato' => 'GIGANTE',
        ])->assertStatus(422)->assertJsonPath('erro.codigo', 'VALIDACAO_FALHOU');
    }

    public function test_gerente_atualiza_e_desativa_unidade(): void
    {
        $this->como('gerente@raizes.test');

        $this->putJson('/api/v1/unidades/3', ['ativa' => false])
            ->assertOk()
            ->assertJsonPath('ativa', false);

        $this->getJson('/api/v1/unidades')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/unidades/3/cardapio')->assertStatus(404);
    }

    public function test_atualizar_unidade_inexistente_retorna_404(): void
    {
        $this->como('gerente@raizes.test');

        $this->putJson('/api/v1/unidades/999', ['nome' => 'Qualquer'])
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'UNIDADE_NAO_ENCONTRADA');
    }

    // ---------- cardápio por unidade ----------

    public function test_gerente_inclui_produto_no_cardapio_e_cria_estoque_zerado(): void
    {
        $this->como('gerente@raizes.test');
        $novo = Produto::create(['nome' => 'Beiju', 'categoria' => 'TAPIOCA', 'preco_base' => 10, 'sazonal' => false, 'ativo' => true]);

        $this->putJson("/api/v1/unidades/3/cardapio/{$novo->id}", ['precoUnidade' => 11.9])
            ->assertStatus(201)
            ->assertJsonPath('precoUnidade', 11.9)
            ->assertJsonPath('disponivel', true);

        $this->assertDatabaseHas('estoques', ['unidade_id' => 3, 'produto_id' => $novo->id, 'quantidade' => 0]);
        $this->assertDatabaseHas('auditorias', ['acao' => 'cardapio.item_atualizado']);
    }

    public function test_gerente_altera_preco_de_item_existente_sem_zerar_estoque(): void
    {
        $this->como('gerente@raizes.test');

        $this->putJson('/api/v1/unidades/1/cardapio/1', ['precoUnidade' => 14, 'disponivel' => false])
            ->assertStatus(200)
            ->assertJsonPath('precoUnidade', 14)
            ->assertJsonPath('disponivel', false);

        $this->assertSame(100, Estoque::where('unidade_id', 1)->where('produto_id', 1)->value('quantidade'));

        $ids = collect($this->getJson('/api/v1/unidades/1/cardapio')->json('data'))->pluck('produtoId');
        $this->assertFalse($ids->contains(1)); // indisponível não aparece
    }

    public function test_item_de_cardapio_com_produto_inexistente_retorna_404(): void
    {
        $this->como('gerente@raizes.test');

        $this->putJson('/api/v1/unidades/1/cardapio/999', ['precoUnidade' => 10])
            ->assertStatus(404)
            ->assertJsonPath('erro.codigo', 'PRODUTO_NAO_ENCONTRADO');
    }

    public function test_vigencia_invertida_retorna_422(): void
    {
        $this->como('gerente@raizes.test');

        $this->putJson('/api/v1/unidades/1/cardapio/1', [
            'precoUnidade' => 10,
            'vigenteDe' => '2026-07-10',
            'vigenteAte' => '2026-06-01',
        ])->assertStatus(422)->assertJsonPath('erro.detalhes.0.campo', 'vigenteAte');
    }

    public function test_atendente_nao_altera_cardapio(): void
    {
        $this->como('atendente@raizes.test');

        $this->putJson('/api/v1/unidades/1/cardapio/1', ['precoUnidade' => 10])
            ->assertStatus(403);
    }
}
