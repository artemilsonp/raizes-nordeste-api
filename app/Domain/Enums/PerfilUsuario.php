<?php

namespace App\Domain\Enums;

enum PerfilUsuario: string
{
    case CLIENTE = 'CLIENTE';
    case ATENDENTE = 'ATENDENTE';
    case COZINHA = 'COZINHA';
    case GERENTE = 'GERENTE';

    public function ehFuncionario(): bool
    {
        return $this !== self::CLIENTE;
    }

    /** Perfis que precisam estar lotados em uma unidade. */
    public function exigeUnidade(): bool
    {
        return $this === self::ATENDENTE || $this === self::COZINHA;
    }

    /** @return string[] */
    public static function valores(): array
    {
        return array_map(fn (self $p) => $p->value, self::cases());
    }
}
