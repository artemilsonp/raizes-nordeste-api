<?php

namespace App\Domain\Models;

use App\Domain\Exceptions\RegraDeNegocioException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContaFidelidade extends Model
{
    public const CREATED_AT = null;
    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'contas_fidelidade';

    protected $fillable = ['usuario_id', 'saldo_pontos'];

    protected function casts(): array
    {
        return ['saldo_pontos' => 'integer'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function movimentos(): HasMany
    {
        return $this->hasMany(MovimentoPontos::class, 'conta_id');
    }

    public function acumular(int $pontos): void
    {
        $this->saldo_pontos += max(0, $pontos);
    }

    public function resgatar(int $pontos): void
    {
        if ($pontos > $this->saldo_pontos) {
            throw new RegraDeNegocioException('SALDO_PONTOS_INSUFICIENTE', 'Saldo de pontos insuficiente para o resgate.', 409);
        }

        $this->saldo_pontos -= $pontos;
    }
}
