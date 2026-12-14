<?php

namespace App\Http\Requests;

use App\Domain\Enums\CanalPedido;
use App\Domain\Enums\StatusPedido;
use App\Domain\Exceptions\FiltroInvalidoException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filtros de GET /pedidos: ?canalPedido=&status=&unidadeId=&page=&limit= */
class ListarPedidosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'canalPedido' => ['sometimes', 'string', Rule::enum(CanalPedido::class)],
            'status' => ['sometimes', 'string', Rule::enum(StatusPedido::class)],
            'unidadeId' => ['sometimes', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'canalPedido.enum' => 'Canal inválido. Use APP, TOTEM, BALCAO, PICKUP ou WEB.',
            'status.enum' => 'Status inválido. Use ' . implode(', ', StatusPedido::valores()) . '.',
            'unidadeId.integer' => 'O filtro unidadeId deve ser um número inteiro.',
            'unidadeId.min' => 'O filtro unidadeId deve ser no mínimo 1.',
            'page.integer' => 'O parâmetro page deve ser um número inteiro.',
            'page.min' => 'O parâmetro page deve ser no mínimo 1.',
            'limit.integer' => 'O parâmetro limit deve ser um número inteiro.',
            'limit.min' => 'O parâmetro limit deve ser no mínimo 1.',
            'limit.max' => 'O parâmetro limit deve ser no máximo 100.',
        ];
    }

    /** Nas listagens de pedidos a falha de validação tem código próprio: FILTRO_INVALIDO. */
    protected function failedValidation(Validator $validator): void
    {
        $detalhes = [];
        foreach ($validator->errors()->messages() as $campo => $mensagens) {
            foreach ($mensagens as $mensagem) {
                $detalhes[] = ['campo' => $campo, 'mensagem' => $mensagem];
            }
        }

        throw new FiltroInvalidoException($detalhes);
    }

    /** @return array{canalPedido: ?string, status: ?string, unidadeId: ?int} */
    public function filtros(): array
    {
        return [
            'canalPedido' => $this->query('canalPedido'),
            'status' => $this->query('status'),
            'unidadeId' => $this->has('unidadeId') ? (int) $this->query('unidadeId') : null,
        ];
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
