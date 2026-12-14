<?php

namespace App\Domain\Pagamento;

use App\Domain\Enums\StatusPagamento;

/** Resposta do gateway de pagamento, já traduzida para o vocabulário do domínio. */
final class ResultadoPagamento
{
    /** @param array<string, mixed> $payload */
    public function __construct(
        public readonly StatusPagamento $status,
        public readonly ?string $transacaoExterna,
        public readonly ?string $motivo = null,
        public readonly array $payload = [],
    ) {
    }
}
