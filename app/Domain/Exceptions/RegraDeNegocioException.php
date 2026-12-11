<?php

namespace App\Domain\Exceptions;

use RuntimeException;

/**
 * Exceção base das regras de negócio. Carrega o código de erro padronizado
 * e o status HTTP que a camada de API deve devolver.
 */
class RegraDeNegocioException extends RuntimeException
{
    /**
     * @param array<int, array{campo: ?string, mensagem: string}> $detalhes
     */
    public function __construct(
        private readonly string $codigo,
        string $mensagem,
        private readonly int $status = 409,
        private readonly array $detalhes = [],
    ) {
        parent::__construct($mensagem);
    }

    public function codigo(): string
    {
        return $this->codigo;
    }

    public function status(): int
    {
        return $this->status;
    }

    /** @return array<int, array{campo: ?string, mensagem: string}> */
    public function detalhes(): array
    {
        return $this->detalhes;
    }
}
