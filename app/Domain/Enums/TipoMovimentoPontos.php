<?php

namespace App\Domain\Enums;

enum TipoMovimentoPontos: string
{
    case ACUMULO = 'ACUMULO';
    case RESGATE = 'RESGATE';
    case ESTORNO = 'ESTORNO';
}
