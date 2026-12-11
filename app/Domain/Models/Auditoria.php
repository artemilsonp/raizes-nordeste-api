<?php

namespace App\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Auditoria extends Model
{
    public const CREATED_AT = 'criado_em';
    public const UPDATED_AT = null;

    protected $table = 'auditorias';

    protected $fillable = ['usuario_id', 'acao', 'entidade', 'entidade_id', 'dados_antes', 'dados_depois', 'ip'];

    protected function casts(): array
    {
        return ['dados_antes' => 'array', 'dados_depois' => 'array'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
