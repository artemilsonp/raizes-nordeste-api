<?php

namespace App\Application\Usuarios;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\UsuarioRepository;
use App\Domain\Enums\PerfilUsuario;
use App\Domain\Exceptions\EmailJaCadastradoException;
use App\Domain\Exceptions\SemPermissaoException;
use App\Domain\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Caso de uso: cadastrar usuário (cliente público; demais perfis só por GERENTE). */
class CadastrarUsuario
{
    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly AuditoriaRegistrador $auditoria,
    ) {
    }

    /**
     * @param array<string, mixed> $dados dados já validados pela camada de API
     */
    public function executar(array $dados, ?Usuario $ator = null): Usuario
    {
        $perfil = isset($dados['perfil']) ? PerfilUsuario::from($dados['perfil']) : PerfilUsuario::CLIENTE;

        if ($perfil !== PerfilUsuario::CLIENTE && ! $ator?->temPerfil(PerfilUsuario::GERENTE)) {
            throw new SemPermissaoException('Somente o Gerente pode cadastrar usuários com este perfil.');
        }

        if ($this->usuarios->emailExiste($dados['email'])) {
            throw new EmailJaCadastradoException();
        }

        return DB::transaction(function () use ($dados, $perfil, $ator) {
            $consentimento = (bool) ($dados['consentimentoFidelidade'] ?? false);

            $usuario = new Usuario([
                'nome' => trim($dados['nome']),
                'email' => mb_strtolower(trim($dados['email'])),
                'senha_hash' => Hash::make($dados['senha']),
                'unidade_id' => $dados['unidadeId'] ?? null,
                // Data de nascimento só é guardada com consentimento (minimização de dados).
                'data_nascimento' => $consentimento ? ($dados['dataNascimento'] ?? null) : null,
            ]);
            $usuario->perfil = $perfil; // fora do fillable: só definido por este caso de uso

            if ($consentimento) {
                $usuario->registrarConsentimento($dados['versaoTermo']);
            }

            $this->usuarios->salvar($usuario);

            if ($consentimento) {
                $this->usuarios->garantirContaFidelidade($usuario);
            }

            $this->auditoria->registrar(
                'usuario.cadastrado',
                'usuarios',
                $usuario->id,
                null,
                ['perfil' => $perfil->value, 'consentimentoFidelidade' => $consentimento],
                $ator?->id ?? $usuario->id,
            );

            return $usuario;
        });
    }
}
