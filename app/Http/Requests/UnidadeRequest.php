<?php

namespace App\Http\Requests;

use App\Domain\Enums\FormatoUnidade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Cadastro (POST: campos obrigatórios) e atualização parcial (PUT: apenas os enviados). */
class UnidadeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // perfil GERENTE exigido na rota
    }

    public function rules(): array
    {
        $obrigatorio = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'nome' => [$obrigatorio, 'string', 'min:2', 'max:120'],
            'cidade' => [$obrigatorio, 'string', 'min:2', 'max:80'],
            'uf' => [$obrigatorio, 'string', 'size:2', 'alpha'],
            'regiao' => [$obrigatorio, 'string', 'min:2', 'max:30'],
            'formato' => [$obrigatorio, Rule::enum(FormatoUnidade::class)],
            'ativa' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'uf.size' => 'A UF deve ter 2 letras.',
            'uf.alpha' => 'A UF deve conter apenas letras.',
            'formato.enum' => 'Formato inválido. Use COMPLETA ou REDUZIDA.',
            'string' => 'O campo :attribute deve ser um texto.',
            'min' => 'O campo :attribute é curto demais.',
            'max' => 'O campo :attribute é longo demais.',
            'ativa.boolean' => 'O campo ativa deve ser true ou false.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('uf'))) {
            $this->merge(['uf' => mb_strtoupper($this->input('uf'))]);
        }
    }
}
