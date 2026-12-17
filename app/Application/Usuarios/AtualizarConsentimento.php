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
            // LGPD: guarda o valor anterior para a auditoria registrar a mudança do consentimento (antes e depois, com a versão do termo).
            $antes = ['consentimentoFidelidade' => (bool) $usuario->consentimento_fidelidade];

            if ($consentimento) {
                $usuario->registrarConsentimento($versaoTermo);
            } else {
                $usuario->revogarConsentimento($versaoTermo);
            }

            $this->usuarios->salvar($usuario);

            if ($consentimento) {
                // Ao consentir, cria a conta de fidelidade (se ainda não existir) para o cliente poder acumular pontos.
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
