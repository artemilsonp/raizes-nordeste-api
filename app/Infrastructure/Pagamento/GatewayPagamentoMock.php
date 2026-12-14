<?php

namespace App\Infrastructure\Pagamento;

use App\Domain\Contracts\GatewayPagamento;
use App\Domain\Enums\StatusPagamento;
use App\Domain\Pagamento\ResultadoPagamento;

/**
 * Gateway simulado (não há integração real, conforme o enunciado).
 * O resultado padrão é APROVADO; o cabeçalho X-Mock-Pagamento força RECUSADO ou TIMEOUT.
 */
class GatewayPagamentoMock implements GatewayPagamento
{
    public function solicitar(float $valor, string $referencia, ?string $simulacao = null): ResultadoPagamento
    {
        $modo = strtoupper($simulacao ?? 'APROVADO');
        $transacao = 'MOCK-' . strtoupper(bin2hex(random_bytes(3)));
        $payload = ['referencia' => $referencia, 'valor' => $valor, 'simulacao' => $modo];

        return match ($modo) {
            'RECUSADO' => new ResultadoPagamento(
                StatusPagamento::RECUSADO,
                $transacao,
                'Pagamento recusado (simulado)',
                $payload,
            ),
            // No timeout o gateway não respondeu: não há identificador de transação.
            'TIMEOUT' => new ResultadoPagamento(
                StatusPagamento::TIMEOUT,
                null,
                'O gateway não respondeu a tempo (simulado)',
                $payload,
            ),
            default => new ResultadoPagamento(StatusPagamento::APROVADO, $transacao, null, $payload),
        };
    }
}
