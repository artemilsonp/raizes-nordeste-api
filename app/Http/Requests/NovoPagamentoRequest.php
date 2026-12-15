<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/** Corpo de POST /pedidos/{id}/pagamentos: { "formaPagamento": "MOCK" } e cabeçalho X-Mock-Pagamento. */
class NovoPagamentoRequest extends FormRequest
{
    private const SIMULACOES = ['APROVADO', 'RECUSADO', 'TIMEOUT'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'formaPagamento' => ['sometimes', 'string', 'in:MOCK'],
        ];
    }

    public function messages(): array
    {
        return [
            'formaPagamento.in' => 'Forma de pagamento inválida. Use MOCK.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $simulacao = $this->header('X-Mock-Pagamento');
                if ($simulacao !== null
                    && config('raizes.mock_pagamento_por_cabecalho')
                    && ! in_array(strtoupper($simulacao), self::SIMULACOES, true)) {
                    $validator->errors()->add('X-Mock-Pagamento', 'Use APROVADO, RECUSADO ou TIMEOUT.');
                }
            },
        ];
    }

    /** O cabeçalho só vale onde o ambiente permite simular o gateway (local e testes). */
    public function simulacaoPagamento(): ?string
    {
        if (! config('raizes.mock_pagamento_por_cabecalho')) {
            return null;
        }

        $valor = $this->header('X-Mock-Pagamento');

        return $valor !== null ? strtoupper($valor) : null;
    }
}
