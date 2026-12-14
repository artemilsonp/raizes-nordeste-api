<?php

namespace App\Application\Pedidos;

use App\Domain\Contracts\PedidoRepository;
use App\Domain\Enums\PerfilUsuario;
use App\Domain\Exceptions\PedidoNaoEncontradoException;
use App\Domain\Exceptions\SemPermissaoException;
use App\Domain\Models\Pedido;
use App\Domain\Models\Usuario;

/** Caso de uso: consultar um pedido respeitando o escopo de cada perfil. */
class ConsultarPedido
{
    public function __construct(private readonly PedidoRepository $pedidos)
    {
    }

    public function executar(int $id, Usuario $usuario): Pedido
    {
        $pedido = $this->pedidos->porId($id) ?? throw new PedidoNaoEncontradoException();

        $permitido = match ($usuario->perfil) {
            PerfilUsuario::GERENTE => true,
            PerfilUsuario::CLIENTE => (int) $pedido->cliente_id === (int) $usuario->id,
            PerfilUsuario::ATENDENTE, PerfilUsuario::COZINHA => (int) $pedido->unidade_id === (int) $usuario->unidade_id,
        };

        if (! $permitido) {
            throw new SemPermissaoException('Você não tem acesso a este pedido.');
        }

        return $pedido;
    }
}
