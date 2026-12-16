<?php

namespace App\Http\Requests;

use App\Domain\Enums\CanalPedido;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Corpo e cabeçalhos de POST /pedidos (CLIENTE, ATENDENTE e GERENTE; a rota já filtra o perfil). */
class CriarPedidoRequest extends FormRequest
{
    private const SIMULACOES = ['APROVADO', 'RECUSADO', 'TIMEOUT'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'canalPedido' => ['required', 'string', Rule::enum(CanalPedido::class)],
            'unidadeId' => ['required', 'integer', 'min:1'],
            'clienteId' => ['nullable', 'integer', 'exists:usuarios,id'],
            'formaPagamento' => ['sometimes', 'string', 'in:MOCK'],
            'resgatarPontos' => ['sometimes', 'integer', 'min:0', 'multiple_of:' . (int) config('raizes.fidelidade.pontos_para_resgate')],
            'itens' => ['required', 'array', 'min:1', 'max:50'],
            'itens.*.produtoId' => ['required', 'integer', 'min:1'],
            'itens.*.quantidade' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    public function messages(): array
    {
        return [
            'canalPedido.required' => 'O campo canalPedido é obrigatório. Use APP, TOTEM, BALCAO, PICKUP ou WEB.',
            'canalPedido.enum' => 'Canal inválido. Use APP, TOTEM, BALCAO, PICKUP ou WEB.',
            'unidadeId.required' => 'O campo unidadeId é obrigatório.',
            'unidadeId.integer' => 'O campo unidadeId deve ser um número inteiro.',
            'clienteId.exists' => 'O cliente informado não existe.',
            'formaPagamento.in' => 'Forma de pagamento inválida. Use MOCK.',
            'resgatarPontos.integer' => 'O campo resgatarPontos deve ser um número inteiro.',
            'resgatarPontos.min' => 'O campo resgatarPontos não pode ser negativo.',
            'resgatarPontos.multiple_of' => 'O resgate deve ser em múltiplos de ' . (int) config('raizes.fidelidade.pontos_para_resgate') . ' pontos.',
            'itens.required' => 'Informe ao menos um item no pedido.',
            'itens.min' => 'Informe ao menos um item no pedido.',
            'itens.max' => 'Um pedido aceita no máximo 50 itens.',
            'itens.*.produtoId.required' => 'Informe o produtoId do item.',
            'itens.*.produtoId.integer' => 'O produtoId deve ser um número inteiro.',
            'itens.*.quantidade.required' => 'Informe a quantidade do item.',
            'itens.*.quantidade.integer' => 'A quantidade deve ser um número inteiro.',
            'itens.*.quantidade.min' => 'A quantidade deve ser de pelo menos 1.',
            'itens.*.quantidade.max' => 'A quantidade máxima por item é 999.',
        ];
    }

    /** Valida os cabeçalhos, que não passam pelas regras do corpo. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $chave = $this->header('Idempotency-Key');
                if ($chave !== null && ! preg_match('/^[A-Za-z0-9._:-]{1,60}$/', $chave)) {
                    $validator->errors()->add(
                        'Idempotency-Key',
                        'Use de 1 a 60 caracteres: letras, números, ponto, hífen, dois-pontos ou sublinhado.'
                    );
                }

                $simulacao = $this->header('X-Mock-Pagamento');
                if ($simulacao !== null
                    && config('raizes.mock_pagamento_por_cabecalho')
                    && ! in_array(strtoupper($simulacao), self::SIMULACOES, true)) {
                    $validator->errors()->add('X-Mock-Pagamento', 'Use APROVADO, RECUSADO ou TIMEOUT.');
                }
            },
        ];
    }

    public function chaveIdempotencia(): ?string
    {
        return $this->header('Idempotency-Key');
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
