<?php

namespace Database\Seeders;

use App\Domain\Enums\TipoCampanha;
use App\Domain\Models\Campanha;
use Illuminate\Database\Seeder;

class CampanhasSeeder extends Seeder
{
    public function run(): void
    {
        Campanha::create([
            'nome' => 'Desconto de 10% acima de R$ 20',
            'tipo' => TipoCampanha::PERCENTUAL,
            'regra' => ['percentual' => 10, 'valor_minimo' => 20],
            'inicio' => '2026-01-01',
            'fim' => '2026-12-31',
            'ativa' => true,
        ]);

        Campanha::create([
            'nome' => 'Pontos em dobro no São João',
            'tipo' => TipoCampanha::PONTOS_EXTRAS,
            'regra' => ['multiplicador' => 2],
            'inicio' => '2026-06-01',
            'fim' => '2026-06-30',
            'ativa' => true,
        ]);
    }
}
