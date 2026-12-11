<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Contracts\UsuarioRepository;
use App\Domain\Models\ContaFidelidade;
use App\Domain\Models\Usuario;

class EloquentUsuarioRepository implements UsuarioRepository
{
    public function porEmail(string $email): ?Usuario
    {
        return Usuario::where('email', mb_strtolower(trim($email)))->first();
    }

    public function emailExiste(string $email): bool
    {
        return Usuario::where('email', mb_strtolower(trim($email)))->exists();
    }

    public function salvar(Usuario $usuario): Usuario
    {
        $usuario->save();

        return $usuario;
    }

    public function garantirContaFidelidade(Usuario $usuario): ContaFidelidade
    {
        return ContaFidelidade::firstOrCreate(
            ['usuario_id' => $usuario->id],
            ['saldo_pontos' => 0],
        );
    }
}
