<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Corpo de POST /estoque/movimentos (perfil GERENTE exigido na rota). */
class MovimentoEstoqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'unidadeId' => ['required', 'integer', 'min:1'],
            'produtoId' => ['required', 'integer', 'min:1'],
            'tipo' => ['required', 'string', Rule::in(['ENTRADA', 'SAIDA', 'AJUSTE'])],
            'quantidade' => ['required', 'integer', 'min:0', 'max:1000000'],
            'motivo' => ['nullable', 'string', 'max:200', 'required_if:tipo,AJUSTE'],
        ];
    }

    public function messages(): array
    {
        return [
            'unidadeId.required' => 'O campo unidadeId é obrigatório.',
            'produtoId.required' => 'O campo produtoId é obrigatório.',
            'tipo.required' => 'O campo tipo é obrigatório.',
            'tipo.in' => 'Tipo inválido. Use ENTRADA, SAIDA ou AJUSTE.',
            'quantidade.required' => 'O campo quantidade é obrigatório.',
            'quantidade.integer' => 'A quantidade deve ser um número inteiro.',
            'quantidade.min' => 'A quantidade não pode ser negativa.',
            'quantidade.max' => 'A quantidade excede o limite permitido.',
            'motivo.required_if' => 'Informe o motivo do ajuste.',
            'motivo.max' => 'O motivo deve ter no máximo 200 caracteres.',
        ];
    }

    /** Entrada e saída precisam de pelo menos 1 unidade; só o ajuste aceita zerar o saldo. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $tipo = $this->input('tipo');
                $quantidade = $this->input('quantidade');

                if (in_array($tipo, ['ENTRADA', 'SAIDA'], true)
                    && is_numeric($quantidade)
                    && (int) $quantidade < 1
                    && ! $validator->errors()->has('quantidade')) {
                    $validator->errors()->add('quantidade', 'A quantidade deve ser de pelo menos 1.');
                }
            },
        ];
    }
}
