<?php

namespace App\Domain\Contracts;

use App\Domain\Models\ContaFidelidade;
use App\Domain\Models\Usuario;

interface UsuarioRepository
{
    public function porEmail(string $email): ?Usuario;

    public function emailExiste(string $email): bool;

    public function salvar(Usuario $usuario): Usuario;

    public function garantirContaFidelidade(Usuario $usuario): ContaFidelidade;
}
