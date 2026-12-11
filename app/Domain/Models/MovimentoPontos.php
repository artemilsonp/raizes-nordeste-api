<?php

namespace App\Domain\Models;

use App\Domain\Enums\TipoMovimentoPontos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimentoPontos extends Model
{
    public const CREATED_AT = 'criado_em';
    public const UPDATED_AT = null;

    protected $table = 'movimentos_pontos';

    protected $fillable = ['conta_id', 'pedido_id', 'tipo', 'pontos', 'saldo_apos'];

    protected function casts(): array
    {
        return ['tipo' => TipoMovimentoPontos::class, 'pontos' => 'integer', 'saldo_apos' => 'integer'];
    }

    public function conta(): BelongsTo
    {
        return $this->belongsTo(ContaFidelidade::class, 'conta_id');
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }
}
