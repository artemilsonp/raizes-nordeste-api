<?php

namespace App\Domain\Models;

use App\Domain\Enums\CanalPedido;
use App\Domain\Enums\StatusPedido;
use App\Domain\Exceptions\TransicaoInvalidaException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    public const CREATED_AT = 'criado_em';
    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'pedidos';

    protected $fillable = [
        'cliente_id', 'unidade_id', 'canal_pedido', 'status', 'subtotal', 'desconto', 'total',
        'forma_pagamento', 'chave_idempotencia', 'campanha_id',
    ];

    protected function casts(): array
    {
        return [
            'canal_pedido' => CanalPedido::class,
            'status' => StatusPedido::class,
            'subtotal' => 'decimal:2',
            'desconto' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cliente_id');
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class, 'unidade_id');
    }

    public function campanha(): BelongsTo
    {
        return $this->belongsTo(Campanha::class, 'campanha_id');
    }

    public function itens(): HasMany
    {
        return $this->hasMany(ItemPedido::class, 'pedido_id');
    }

    public function pagamentos(): HasMany
    {
        return $this->hasMany(Pagamento::class, 'pedido_id');
    }

    // ---- regras de domínio ----

    /** Recalcula subtotal, desconto e total a partir dos itens carregados. */
    public function calcularTotais(float $desconto = 0.0): void
    {
        $subtotal = round((float) $this->itens->sum(fn (ItemPedido $i) => (float) $i->subtotal), 2);
        // O desconto nunca passa do subtotal: o total do pedido não fica negativo.
        $desconto = min(round($desconto, 2), $subtotal);

        $this->subtotal = $subtotal;
        $this->desconto = $desconto;
        $this->total = round($subtotal - $desconto, 2);
    }

    /** Aplica uma transição de status validando a máquina de estados (RN08). */
    public function mudarStatus(StatusPedido $novo): void
    {
        if (! $this->status->podeIrPara($novo)) {
            throw new TransicaoInvalidaException($this->status, $novo);
        }

        $this->status = $novo;
    }
}
