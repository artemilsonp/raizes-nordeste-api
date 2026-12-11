<?php

namespace App\Domain\Models;

use App\Domain\Enums\PerfilUsuario;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens;

    public const CREATED_AT = 'criado_em';
    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'usuarios';

    protected $fillable = [
        'nome', 'email', 'senha_hash', 'perfil', 'unidade_id', 'data_nascimento',
        'consentimento_fidelidade', 'consentimento_em', 'versao_termo',
    ];

    protected $hidden = ['senha_hash'];

    protected function casts(): array
    {
        return [
            'perfil' => PerfilUsuario::class,
            'data_nascimento' => 'date:Y-m-d',
            'consentimento_fidelidade' => 'boolean',
            'consentimento_em' => 'datetime',
            'anonimizado_em' => 'datetime',
        ];
    }

    /** A coluna de senha deste projeto chama-se senha_hash. */
    public function getAuthPassword(): string
    {
        return $this->senha_hash;
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class, 'unidade_id');
    }

    public function contaFidelidade(): HasOne
    {
        return $this->hasOne(ContaFidelidade::class, 'usuario_id');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'cliente_id');
    }

    // ---- regras de domínio ----

    public function temPerfil(PerfilUsuario ...$perfis): bool
    {
        return in_array($this->perfil, $perfis, true);
    }

    public function registrarConsentimento(string $versaoTermo): void
    {
        $this->consentimento_fidelidade = true;
        $this->consentimento_em = now();
        $this->versao_termo = $versaoTermo;
    }

    /** Revogar o consentimento remove os dados usados só em campanhas segmentadas. */
    public function revogarConsentimento(string $versaoTermo): void
    {
        $this->consentimento_fidelidade = false;
        $this->consentimento_em = now();
        $this->versao_termo = $versaoTermo;
        $this->data_nascimento = null;
    }

    /** Anonimiza os dados pessoais, preservando o registro para pedidos e auditoria. */
    public function anonimizar(): void
    {
        $this->nome = 'Cliente anonimizado';
        $this->email = 'anonimo-' . $this->id . '-' . Str::lower(Str::random(10)) . '@anonimo.invalid';
        $this->senha_hash = Hash::make(Str::random(40));
        $this->data_nascimento = null;
        $this->consentimento_fidelidade = false;
        $this->anonimizado_em = now();
    }

    public function estaAnonimizado(): bool
    {
        return $this->anonimizado_em !== null;
    }
}
