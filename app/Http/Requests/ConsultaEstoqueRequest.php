<?php

namespace App\Http\Requests;

use App\Domain\Enums\PerfilUsuario;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/** Parâmetros de GET /estoque (?unidadeId=&abaixoDoMinimo=&page=&limit=). */
class ConsultaEstoqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // perfis GERENTE e ATENDENTE exigidos na rota
    }

    public function rules(): array
    {
        return [
            'unidadeId' => ['sometimes', 'integer', 'min:1'],
            'abaixoDoMinimo' => ['sometimes', 'in:true,false,1,0'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'unidadeId.integer' => 'O parâmetro unidadeId deve ser um número inteiro.',
            'abaixoDoMinimo.in' => 'O parâmetro abaixoDoMinimo deve ser true ou false.',
            'page.integer' => 'O parâmetro page deve ser um número inteiro.',
            'page.min' => 'O parâmetro page deve ser no mínimo 1.',
            'limit.integer' => 'O parâmetro limit deve ser um número inteiro.',
            'limit.min' => 'O parâmetro limit deve ser no mínimo 1.',
            'limit.max' => 'O parâmetro limit deve ser no máximo 100.',
        ];
    }

    /** O Gerente não tem unidade de lotação: precisa dizer qual unidade quer consultar. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->user()?->perfil === PerfilUsuario::GERENTE && ! $this->filled('unidadeId')) {
                    $validator->errors()->add('unidadeId', 'Informe a unidade a consultar (unidadeId).');
                }
            },
        ];
    }

    public function unidadeId(): ?int
    {
        return $this->filled('unidadeId') ? (int) $this->query('unidadeId') : null;
    }

    public function pagina(): int
    {
        return (int) $this->query('page', 1);
    }

    public function limite(): int
    {
        return (int) $this->query('limit', 20);
    }

    public function abaixoDoMinimo(): bool
    {
        return $this->boolean('abaixoDoMinimo');
    }
}
