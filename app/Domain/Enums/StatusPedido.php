<?php

namespace App\Domain\Enums;

enum StatusPedido: string
{
    case AGUARDANDO_PAGAMENTO = 'AGUARDANDO_PAGAMENTO';
    case PAGAMENTO_PENDENTE = 'PAGAMENTO_PENDENTE';
    case EM_PREPARO = 'EM_PREPARO';
    case PRONTO = 'PRONTO';
    case ENTREGUE = 'ENTREGUE';
    case CANCELADO = 'CANCELADO';

    /**
     * Transições permitidas (Quadro 11 da documentação).
     *
     * @return self[]
     */
    public function transicoesPermitidas(): array
    {
        return match ($this) {
            self::AGUARDANDO_PAGAMENTO => [self::EM_PREPARO, self::PAGAMENTO_PENDENTE, self::CANCELADO],
            self::PAGAMENTO_PENDENTE => [self::EM_PREPARO, self::CANCELADO],
            self::EM_PREPARO => [self::PRONTO, self::CANCELADO],
            self::PRONTO => [self::ENTREGUE, self::CANCELADO],
            self::ENTREGUE, self::CANCELADO => [],
        };
    }

    public function podeIrPara(self $destino): bool
    {
        return in_array($destino, $this->transicoesPermitidas(), true);
    }

    public function ehFinal(): bool
    {
        return $this === self::ENTREGUE || $this === self::CANCELADO;
    }

    /** Estados em que o pagamento ainda não foi concluído. */
    public function aguardaPagamento(): bool
    {
        return $this === self::AGUARDANDO_PAGAMENTO || $this === self::PAGAMENTO_PENDENTE;
    }

    /** @return string[] */
    public static function valores(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
