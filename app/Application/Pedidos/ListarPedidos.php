<?php

namespace App\Application\Pedidos;

use App\Domain\Contracts\PedidoRepository;
use App\Domain\Enums\PerfilUsuario;
use App\Domain\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Caso de uso: listar pedidos conforme o perfil.
 * Cliente vê só os seus; Atendente e Cozinha, os da sua unidade; Gerente vê todos e pode filtrar por unidade.
 */
class ListarPedidos
{
    public function __construct(private readonly PedidoRepository $pedidos)
    {
    }

    /** @param array{canalPedido: ?string, status: ?string, unidadeId: ?int} $filtros */
    public function executar(array $filtros, int $pagina, int $limite, Usuario $usuario): LengthAwarePaginator
    {
        // O escopo do perfil é imposto aqui e sobrescreve qualquer filtro enviado pelo cliente da API.
        $escopo = match ($usuario->perfil) {
            PerfilUsuario::CLIENTE => ['clienteId' => $usuario->id, 'unidadeId' => null],
            PerfilUsuario::ATENDENTE, PerfilUsuario::COZINHA => ['clienteId' => null, 'unidadeId' => $usuario->unidade_id],
            PerfilUsuario::GERENTE => ['clienteId' => null, 'unidadeId' => $filtros['unidadeId']],
        };

        return $this->pedidos->listar(array_merge($filtros, $escopo), $pagina, $limite);
    }
}
