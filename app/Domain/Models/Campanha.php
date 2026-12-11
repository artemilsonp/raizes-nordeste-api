<?php

namespace App\Domain\Models;

use App\Domain\Enums\TipoCampanha;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Campanha extends Model
{
    public const CREATED_AT = 'criado_em';
    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'campanhas';

    protected $fillable = ['nome', 'tipo', 'regra', 'inicio', 'fim', 'ativa', 'unidade_id'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoCampanha::class,
            'regra' => 'array',
            'inicio' => 'date',
            'fim' => 'date',
            'ativa' => 'boolean',
        ];
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class, 'unidade_id');
    }

    /** Campanha ativa, dentro do período e (se restrita) da unidade do pedido. */
    public function estaVigente(int $unidadeId, ?CarbonInterface $data = null): bool
    {
        $data ??= now();

        if (! $this->ativa) {
            return false;
        }
        if ($data->lt($this->inicio->startOfDay()) || $data->gt($this->fim->endOfDay())) {
            return false;
        }

        return $this->unidade_id === null || $this->unidade_id === $unidadeId;
    }

    /** Desconto em reais para campanhas do tipo PERCENTUAL; demais tipos não geram desconto. */
    public function calcularDesconto(float $subtotal): float
    {
        if ($this->tipo !== TipoCampanha::PERCENTUAL) {
            return 0.0;
        }

        $minimo = (float) ($this->regra['valor_minimo'] ?? 0);
        if ($subtotal < $minimo) {
            return 0.0;
        }

        $percentual = (float) ($this->regra['percentual'] ?? 0);

        return round($subtotal * $percentual / 100, 2);
    }

    /** Multiplicador de pontos (campanhas PONTOS_EXTRAS); 1 quando não se aplica. */
    public function multiplicadorPontos(): int
    {
        return $this->tipo === TipoCampanha::PONTOS_EXTRAS
            ? max(1, (int) ($this->regra['multiplicador'] ?? 1))
            : 1;
    }
}
