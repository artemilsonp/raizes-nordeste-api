<?php

namespace Database\Seeders;

use App\Domain\Enums\FormatoUnidade;
use App\Domain\Models\Estoque;
use App\Domain\Models\ItemCardapio;
use App\Domain\Models\Produto;
use App\Domain\Models\Unidade;
use Illuminate\Database\Seeder;

/** Unidades, produtos, cardápio por unidade e estoque inicial. */
class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        // ---- Unidades (nem todas são iguais) ----
        $recife = Unidade::create(['nome' => 'Raízes Boa Viagem', 'cidade' => 'Recife', 'uf' => 'PE', 'regiao' => 'Nordeste', 'formato' => FormatoUnidade::COMPLETA, 'ativa' => true]);
        $salvador = Unidade::create(['nome' => 'Raízes Pelourinho', 'cidade' => 'Salvador', 'uf' => 'BA', 'regiao' => 'Nordeste', 'formato' => FormatoUnidade::COMPLETA, 'ativa' => true]);
        $saoPaulo = Unidade::create(['nome' => 'Raízes Paulista', 'cidade' => 'São Paulo', 'uf' => 'SP', 'regiao' => 'Sudeste', 'formato' => FormatoUnidade::REDUZIDA, 'ativa' => true]);

        // ---- Produtos ----
        $tapiocaQueijo = $this->produto('Tapioca de queijo coalho', 'TAPIOCA', 12.50);
        $tapiocaCarne = $this->produto('Tapioca de carne de sol', 'TAPIOCA', 16.00);
        $cuscuz = $this->produto('Cuscuz recheado', 'CUSCUZ', 14.00);
        $bolo = $this->produto('Bolo de macaxeira', 'BOLO', 9.00);
        $sucoCaja = $this->produto('Suco de cajá', 'BEBIDA', 8.00);
        $cafeCompleto = $this->produto('Café da manhã completo', 'COMBO', 24.90);
        $canjica = $this->produto('Canjica', 'JUNINO', 10.00, sazonal: true);
        $pamonha = $this->produto('Pamonha', 'JUNINO', 11.00, sazonal: true);

        // ---- Cardápio por unidade (preço local) + estoque próprio ----
        $basicos = [$tapiocaQueijo, $tapiocaCarne, $cuscuz, $bolo, $sucoCaja];

        foreach ([$recife, $salvador, $saoPaulo] as $unidade) {
            foreach ($basicos as $produto) {
                // Unidade de São Paulo pratica preço 10% maior (exemplo de preço local).
                $fator = $unidade->id === $saoPaulo->id ? 1.10 : 1.00;
                $this->item($unidade, $produto, round($produto->preco_base * $fator, 2));
            }
        }

        // Somente as unidades completas servem café completo e itens juninos.
        foreach ([$recife, $salvador] as $unidade) {
            $this->item($unidade, $cafeCompleto, (float) $cafeCompleto->preco_base);
            foreach ([$canjica, $pamonha] as $junino) {
                $this->item($unidade, $junino, (float) $junino->preco_base, '2026-06-01', '2026-07-10');
            }
        }
    }

    private function produto(string $nome, string $categoria, float $preco, bool $sazonal = false): Produto
    {
        return Produto::create([
            'nome' => $nome,
            'categoria' => $categoria,
            'preco_base' => $preco,
            'sazonal' => $sazonal,
            'ativo' => true,
        ]);
    }

    private function item(Unidade $unidade, Produto $produto, float $preco, ?string $de = null, ?string $ate = null): void
    {
        ItemCardapio::create([
            'unidade_id' => $unidade->id,
            'produto_id' => $produto->id,
            'preco_unidade' => $preco,
            'disponivel' => true,
            'vigente_de' => $de,
            'vigente_ate' => $ate,
        ]);

        Estoque::create([
            'unidade_id' => $unidade->id,
            'produto_id' => $produto->id,
            'quantidade' => 100,
            'estoque_minimo' => 10,
        ]);
    }
}
