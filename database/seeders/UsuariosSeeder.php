<?php

namespace Database\Seeders;

use App\Domain\Contracts\UsuarioRepository;
use App\Domain\Enums\PerfilUsuario;
use App\Domain\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Um usuário de cada perfil. Senha de DESENVOLVIMENTO: Senha@123. */
class UsuariosSeeder extends Seeder
{
    private const SENHA = 'Senha@123';

    public function run(): void
    {
        $this->criar('Gerente Matriz', 'gerente@raizes.test', PerfilUsuario::GERENTE);
        $this->criar('Atendente Boa Viagem', 'atendente@raizes.test', PerfilUsuario::ATENDENTE, unidadeId: 1);
        $this->criar('Cozinha Boa Viagem', 'cozinha@raizes.test', PerfilUsuario::COZINHA, unidadeId: 1);

        // Cliente COM consentimento (acumula pontos).
        $cliente = $this->criar('Maria Souza', 'cliente@raizes.test', PerfilUsuario::CLIENTE, consentimento: true, nascimento: '1995-04-20');
        app(UsuarioRepository::class)->garantirContaFidelidade($cliente);

        // Cliente SEM consentimento (para testar o 403 CONSENTIMENTO_AUSENTE).
        $this->criar('João Pereira', 'cliente2@raizes.test', PerfilUsuario::CLIENTE);
    }

    private function criar(
        string $nome,
        string $email,
        PerfilUsuario $perfil,
        ?int $unidadeId = null,
        bool $consentimento = false,
        ?string $nascimento = null,
    ): Usuario {
        $usuario = new Usuario([
            'nome' => $nome,
            'email' => $email,
            'senha_hash' => Hash::make(self::SENHA),
            'unidade_id' => $unidadeId,
            'data_nascimento' => $consentimento ? $nascimento : null,
        ]);
        $usuario->perfil = $perfil;

        if ($consentimento) {
            $usuario->registrarConsentimento('v1.0');
        }

        $usuario->save();

        return $usuario;
    }
}
