<?php

namespace App\Http\Requests;

use App\Domain\Enums\StatusPedido;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Corpo de PATCH /pedidos/{id}/status: { "status": "PRONTO" } */
class AtualizarStatusPedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(StatusPedido::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'O campo status é obrigatório.',
            'status.enum' => 'Status inválido. Use ' . implode(', ', StatusPedido::valores()) . '.',
        ];
    }

    public function novoStatus(): StatusPedido
    {
        return StatusPedido::from($this->validated('status'));
    }
}
