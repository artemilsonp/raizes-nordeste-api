<?php

namespace App\Domain\Exceptions;

class ConsentimentoAusenteException extends RegraDeNegocioException
{
    public function __construct(string $mensagem = 'O cliente não concedeu consentimento para o programa de fidelidade.')
    {
        parent::__construct('CONSENTIMENTO_AUSENTE', $mensagem, 403);
    }
}
