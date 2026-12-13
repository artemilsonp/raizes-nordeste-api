<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Cadastro (POST) e atualização parcial (PUT) de produto. */
class ProdutoRequest extends FormRequest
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
            'descricao' => ['sometimes', 'nullable', 'string', 'max:500'],
            'categoria' => [$obrigatorio, 'string', 'min:2', 'max:40'],
            'precoBase' => [$obrigatorio, 'numeric', 'gt:0', 'max:9999.99'],
            'sazonal' => ['sometimes', 'boolean'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'string' => 'O campo :attribute deve ser um texto.',
            'min' => 'O campo :attribute é curto demais.',
            'max' => 'O campo :attribute excede o limite permitido.',
            'precoBase.numeric' => 'O preço deve ser um número.',
            'precoBase.gt' => 'O preço deve ser maior que zero.',
            'sazonal.boolean' => 'O campo sazonal deve ser true ou false.',
            'ativo.boolean' => 'O campo ativo deve ser true ou false.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('categoria'))) {
            $this->merge(['categoria' => mb_strtoupper(trim($this->input('categoria')))]);
        }
    }
}
