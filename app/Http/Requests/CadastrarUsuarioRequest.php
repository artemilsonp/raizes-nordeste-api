<?php

namespace App\Http\Requests;

use App\Domain\Enums\PerfilUsuario;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CadastrarUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // a regra de perfil é aplicada no caso de uso
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:160'],
            'senha' => ['required', 'string', Password::min(8)->letters()->mixedCase()->numbers()],
            'perfil' => ['sometimes', 'string', Rule::enum(PerfilUsuario::class)],
            'unidadeId' => ['nullable', 'integer', 'exists:unidades,id'],
            'consentimentoFidelidade' => ['sometimes', 'boolean'],
            'versaoTermo' => ['required_if_accepted:consentimentoFidelidade', 'nullable', 'string', 'max:20'],
            'dataNascimento' => ['nullable', 'date', 'before:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O campo nome é obrigatório.',
            'email.required' => 'O campo email é obrigatório.',
            'email.email' => 'Informe um e-mail em formato válido.',
            'senha.required' => 'O campo senha é obrigatório.',
            'perfil.enum' => 'Perfil inválido. Use CLIENTE, ATENDENTE, COZINHA ou GERENTE.',
            'unidadeId.exists' => 'A unidade informada não existe.',
            'versaoTermo.required_if_accepted' => 'Informe a versão do termo aceito (versaoTermo).',
            'dataNascimento.before' => 'A data de nascimento deve ser anterior a hoje.',
        ];
    }

    /** Regras que dependem de mais de um campo. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $consentimento = $this->boolean('consentimentoFidelidade');

                // Minimização de dados (LGPD): data de nascimento só com consentimento.
                if (! $consentimento && $this->filled('dataNascimento')) {
                    $validator->errors()->add(
                        'dataNascimento',
                        'A data de nascimento só pode ser informada com consentimento para o programa de fidelidade.'
                    );
                }

                // Funcionários de unidade precisam estar lotados em uma.
                $perfil = $this->input('perfil');
                if ($perfil !== null
                    && PerfilUsuario::tryFrom($perfil)?->exigeUnidade()
                    && ! $this->filled('unidadeId')) {
                    $validator->errors()->add('unidadeId', 'Informe a unidade de lotação para este perfil.');
                }
            },
        ];
    }
}
