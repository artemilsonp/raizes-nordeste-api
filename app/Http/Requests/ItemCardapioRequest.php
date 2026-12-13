<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Define preço, disponibilidade e vigência de um produto no cardápio de uma unidade. */
class ItemCardapioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // perfil GERENTE exigido na rota
    }

    public function rules(): array
    {
        return [
            'precoUnidade' => ['required', 'numeric', 'gt:0', 'max:9999.99'],
            'disponivel' => ['sometimes', 'boolean'],
            'vigenteDe' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'vigenteAte' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:vigenteDe'],
        ];
    }

    public function messages(): array
    {
        return [
            'precoUnidade.required' => 'O campo precoUnidade é obrigatório.',
            'precoUnidade.numeric' => 'O preço deve ser um número.',
            'precoUnidade.gt' => 'O preço deve ser maior que zero.',
            'disponivel.boolean' => 'O campo disponivel deve ser true ou false.',
            'vigenteDe.date_format' => 'Use a data no formato AAAA-MM-DD.',
            'vigenteAte.date_format' => 'Use a data no formato AAAA-MM-DD.',
            'vigenteAte.after_or_equal' => 'vigenteAte não pode ser anterior a vigenteDe.',
        ];
    }
}
