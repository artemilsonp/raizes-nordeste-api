<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Parâmetros de GET /fidelidade/saldo e /fidelidade/historico: ?clienteId= (só Gerente), page, limit. */
class ConsultaFidelidadeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'clienteId' => ['sometimes', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'clienteId.integer' => 'O parâmetro clienteId deve ser um número inteiro.',
            'clienteId.min' => 'O parâmetro clienteId deve ser no mínimo 1.',
            'page.integer' => 'O parâmetro page deve ser um número inteiro.',
            'page.min' => 'O parâmetro page deve ser no mínimo 1.',
            'limit.integer' => 'O parâmetro limit deve ser um número inteiro.',
            'limit.min' => 'O parâmetro limit deve ser no mínimo 1.',
            'limit.max' => 'O parâmetro limit deve ser no máximo 100.',
        ];
    }

    public function clienteId(): ?int
    {
        return $this->has('clienteId') ? (int) $this->query('clienteId') : null;
    }

    public function pagina(): int
    {
        return (int) $this->query('page', 1);
    }

    public function limite(): int
    {
        return (int) $this->query('limit', 20);
    }
}
