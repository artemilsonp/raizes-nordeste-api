<?php

namespace App\Domain\Enums;

enum CanalPedido: string
{
    case APP = 'APP';
    case TOTEM = 'TOTEM';
    case BALCAO = 'BALCAO';
    case PICKUP = 'PICKUP';
    case WEB = 'WEB';

    /** @return string[] */
    public static function valores(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
