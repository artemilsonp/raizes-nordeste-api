<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConsentimentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'consentimentoFidelidade' => ['required', 'boolean'],
            'versaoTermo' => ['required', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'consentimentoFidelidade.required' => 'Informe consentimentoFidelidade (true ou false).',
            'consentimentoFidelidade.boolean' => 'consentimentoFidelidade deve ser verdadeiro ou falso.',
            'versaoTermo.required' => 'Informe a versão do termo (versaoTermo).',
        ];
    }
}
