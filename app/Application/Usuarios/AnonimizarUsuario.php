<?php

namespace App\Application\Usuarios;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\UsuarioRepository;
use App\Domain\Models\Usuario;
use Illuminate\Support\Facades\DB;

/**
 * Caso de uso: exclusão de conta a pedido do titular. Os dados pessoais são anonimizados;
 * pedidos e pagamentos permanecem (obrigação fiscal) vinculados ao registro anonimizado.
 */
class AnonimizarUsuario
{
    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly AuditoriaRegistrador $auditoria,
    ) {
    }

    public function executar(Usuario $usuario): void
    {
        DB::transaction(function () use ($usuario) {
            $id = $usuario->id;

            $usuario->anonimizar();
            $this->usuarios->salvar($usuario);
            $usuario->tokens()->delete(); // encerra todas as sessões

            $this->auditoria->registrar('usuario.anonimizado', 'usuarios', $id, null, null, $id);
        });
    }
}
