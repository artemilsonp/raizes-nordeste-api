<?php

namespace App\Domain\Contracts;

interface AuditoriaRegistrador
{
    /**
     * Registra uma ação sensível. Nunca deve receber senhas, tokens ou dados de pagamento.
     *
     * @param array<string, mixed>|null $antes
     * @param array<string, mixed>|null $depois
     */
    public function registrar(
        string $acao,
        string $entidade,
        ?int $entidadeId = null,
        ?array $antes = null,
        ?array $depois = null,
        ?int $usuarioId = null,
    ): void;
}
