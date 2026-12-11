<?php

namespace App\Domain\Models;

use App\Domain\Enums\FormatoUnidade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unidade extends Model
{
    public const CREATED_AT = 'criado_em';
    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'unidades';

    protected $fillable = ['nome', 'cidade', 'uf', 'regiao', 'formato', 'ativa'];

    protected function casts(): array
    {
        return [
            'formato' => FormatoUnidade::class,
            'ativa' => 'boolean',
        ];
    }

    public function itensCardapio(): HasMany
    {
        return $this->hasMany(ItemCardapio::class, 'unidade_id');
    }

    public function estoques(): HasMany
    {
        return $this->hasMany(Estoque::class, 'unidade_id');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'unidade_id');
    }
}
