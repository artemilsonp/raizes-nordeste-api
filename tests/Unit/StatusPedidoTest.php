<?php

namespace Tests\Unit;

use App\Domain\Enums\StatusPedido;
use PHPUnit\Framework\TestCase;

/** Testes puros de domínio (sem framework): máquina de estados do pedido. */
class StatusPedidoTest extends TestCase
{
    public function test_fluxo_feliz_do_pedido(): void
    {
        $this->assertTrue(StatusPedido::AGUARDANDO_PAGAMENTO->podeIrPara(StatusPedido::EM_PREPARO));
        $this->assertTrue(StatusPedido::EM_PREPARO->podeIrPara(StatusPedido::PRONTO));
        $this->assertTrue(StatusPedido::PRONTO->podeIrPara(StatusPedido::ENTREGUE));
    }

    public function test_timeout_leva_a_pagamento_pendente_e_permite_nova_tentativa(): void
    {
        $this->assertTrue(StatusPedido::AGUARDANDO_PAGAMENTO->podeIrPara(StatusPedido::PAGAMENTO_PENDENTE));
        $this->assertTrue(StatusPedido::PAGAMENTO_PENDENTE->podeIrPara(StatusPedido::EM_PREPARO));
    }

    public function test_estados_finais_nao_aceitam_transicao(): void
    {
        foreach (StatusPedido::cases() as $destino) {
            $this->assertFalse(StatusPedido::ENTREGUE->podeIrPara($destino));
            $this->assertFalse(StatusPedido::CANCELADO->podeIrPara($destino));
        }
    }

    public function test_nao_se_pode_voltar_nem_pular_etapas(): void
    {
        $this->assertFalse(StatusPedido::ENTREGUE->podeIrPara(StatusPedido::EM_PREPARO));
        $this->assertFalse(StatusPedido::AGUARDANDO_PAGAMENTO->podeIrPara(StatusPedido::PRONTO));
        $this->assertFalse(StatusPedido::PRONTO->podeIrPara(StatusPedido::EM_PREPARO));
    }

    public function test_pedido_pronto_ainda_pode_ser_cancelado_mas_nao_o_entregue(): void
    {
        $this->assertTrue(StatusPedido::PRONTO->podeIrPara(StatusPedido::CANCELADO));
        $this->assertFalse(StatusPedido::ENTREGUE->podeIrPara(StatusPedido::CANCELADO));
    }
}
