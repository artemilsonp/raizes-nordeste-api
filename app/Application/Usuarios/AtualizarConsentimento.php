<?php

namespace App\Application\Usuarios;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\UsuarioRepository;
use App\Domain\Models\Usuario;
use Illuminate\Support\Facades\DB;

/** Caso de uso: conceder ou revogar o consentimento do programa de fidelidade (LGPD). */
class AtualizarConsentimento
{
    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly AuditoriaRegistrador $auditoria,
    ) {
    }

    public function executar(Usuario $usuario, bool $consentimento, string $versaoTermo): Usuario
    {
        return DB::transaction(function () use ($usuario, $consentimento, $versaoTermo) {
            $antes = ['consentimentoFidelidade' => (bool) $usuario->consentimento_fidelidade];

            if ($consentimento) {
                $usuario->registrarConsentimento($versaoTermo);
            } else {
                $usuario->revogarConsentimento($versaoTermo);
            }

            $this->usuarios->salvar($usuario);

            if ($consentimento) {
                $this->usuarios->garantirContaFidelidade($usuario);
            }

            $this->auditoria->registrar(
                'usuario.consentimento_alterado',
                'usuarios',
                $usuario->id,
                $antes,
                ['consentimentoFidelidade' => $consentimento, 'versaoTermo' => $versaoTermo],
                $usuario->id,
            );

            return $usuario;
        });
    }
}
