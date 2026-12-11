<?php

namespace App\Domain\Enums;

enum StatusPagamento: string
{
    case PENDENTE = 'PENDENTE';
    case APROVADO = 'APROVADO';
    case RECUSADO = 'RECUSADO';
    case TIMEOUT = 'TIMEOUT';
}
