<?php

namespace App\Domain\Enums;

enum TipoMovimentoEstoque: string
{
    case ENTRADA = 'ENTRADA';
    case SAIDA = 'SAIDA';
    case AJUSTE = 'AJUSTE';
    case ESTORNO = 'ESTORNO';
}
