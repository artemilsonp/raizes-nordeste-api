<?php

namespace App\Domain\Models;

use App\Domain\Enums\TipoMovimentoEstoque;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimentoEstoque extends Model
{
    public const CREATED_AT = 'criado_em';
    public const UPDATED_AT = null;

    protected $table = 'movimentos_estoque';

    protected $fillable = ['estoque_id', 'tipo', 'quantidade', 'motivo', 'usuario_id', 'pedido_id'];

    protected function casts(): array
    {
        return ['tipo' => TipoMovimentoEstoque::class, 'quantidade' => 'integer'];
    }

    public function estoque(): BelongsTo
    {
        return $this->belongsTo(Estoque::class, 'estoque_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }
}
