<?php

namespace App\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estoque extends Model
{
    public const CREATED_AT = 'criado_em';
    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'estoques';

    protected $fillable = ['unidade_id', 'produto_id', 'quantidade', 'estoque_minimo'];

    protected function casts(): array
    {
        return ['quantidade' => 'integer', 'estoque_minimo' => 'integer'];
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class, 'unidade_id');
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }

    public function movimentos(): HasMany
    {
        return $this->hasMany(MovimentoEstoque::class, 'estoque_id');
    }

    public function possuiSaldo(int $quantidade): bool
    {
        return $this->quantidade >= $quantidade;
    }

    public function abaixoDoMinimo(): bool
    {
        // Sinaliza necessidade de reposição: saldo menor ou igual ao estoque mínimo.
        return $this->quantidade <= $this->estoque_minimo;
    }
}
