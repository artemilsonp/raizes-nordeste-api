<?php

namespace App\Domain\Enums;

enum TipoCampanha: string
{
    case PERCENTUAL = 'PERCENTUAL';
    case PONTOS_EXTRAS = 'PONTOS_EXTRAS';
}
