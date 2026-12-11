<?php

namespace App\Application\Auth;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\UsuarioRepository;
use App\Domain\Exceptions\CredenciaisInvalidasException;
use App\Domain\Models\Usuario;
use Illuminate\Support\Facades\Hash;

/** Caso de uso: autenticar por e-mail e senha e emitir token de acesso. */
class AutenticarUsuario
{
    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly AuditoriaRegistrador $auditoria,
    ) {
    }

    /**
     * @return array{token: string, expiraEm: string, usuario: Usuario}
     */
    public function executar(string $email, string $senha): array
    {
        $usuario = $this->usuarios->porEmail($email);

        // Mensagem única para e-mail inexistente e senha errada (não revela qual falhou).
        if ($usuario === null || $usuario->estaAnonimizado() || ! Hash::check($senha, $usuario->senha_hash)) {
            throw new CredenciaisInvalidasException();
        }

        $expiraEm = now()->addMinutes(config('raizes.token_minutos'));
        $token = $usuario->createToken('api', ['*'], $expiraEm);

        $this->auditoria->registrar('auth.login', 'usuarios', $usuario->id, null, null, $usuario->id);

        return [
            'token' => $token->plainTextToken,
            'expiraEm' => $expiraEm->toIso8601String(),
            'usuario' => $usuario,
        ];
    }
}
