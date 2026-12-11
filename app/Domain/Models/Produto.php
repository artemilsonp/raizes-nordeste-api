<?php

namespace App\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produto extends Model
{
    public const CREATED_AT = 'criado_em';
    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'produtos';

    protected $fillable = ['nome', 'descricao', 'categoria', 'preco_base', 'sazonal', 'ativo'];

    protected function casts(): array
    {
        return [
            'preco_base' => 'decimal:2',
            'sazonal' => 'boolean',
            'ativo' => 'boolean',
        ];
    }

    public function itensCardapio(): HasMany
    {
        return $this->hasMany(ItemCardapio::class, 'produto_id');
    }
}
