<?php

namespace App\Domain\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemCardapio extends Model
{
    public const CREATED_AT = 'criado_em';
    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'itens_cardapio';

    protected $fillable = ['unidade_id', 'produto_id', 'preco_unidade', 'disponivel', 'vigente_de', 'vigente_ate'];

    protected function casts(): array
    {
        return [
            'preco_unidade' => 'decimal:2',
            'disponivel' => 'boolean',
            'vigente_de' => 'date',
            'vigente_ate' => 'date',
        ];
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class, 'unidade_id');
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }

    /** Item disponível e dentro do período de vigência (quando houver). */
    public function estaVigente(?CarbonInterface $data = null): bool
    {
        $data ??= now();

        // RN03: item marcado como indisponível nunca é vendido.
        if (! $this->disponivel) {
            return false;
        }
        // Itens sazonais só valem dentro do período de vigência (início e fim inclusivos); fora dele, não aparecem no cardápio
        // nem podem ser pedidos.
        if ($this->vigente_de !== null && $data->lt($this->vigente_de->startOfDay())) {
            return false;
        }
        if ($this->vigente_ate !== null && $data->gt($this->vigente_ate->endOfDay())) {
            return false;
        }

        return true;
    }
}
