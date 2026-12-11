<?php

namespace App\Domain\Models;

use App\Domain\Enums\StatusPagamento;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pagamento extends Model
{
    public const CREATED_AT = 'criado_em';
    public const UPDATED_AT = null;

    protected $table = 'pagamentos';

    protected $fillable = ['pedido_id', 'valor', 'status', 'transacao_externa', 'payload_resposta', 'chave_idempotencia'];

    protected function casts(): array
    {
        return [
            'status' => StatusPagamento::class,
            'valor' => 'decimal:2',
            'payload_resposta' => 'array',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function foiAprovado(): bool
    {
        return $this->status === StatusPagamento::APROVADO;
    }
}
