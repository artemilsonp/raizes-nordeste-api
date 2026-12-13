<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Parâmetros de paginação e filtros das listagens públicas (?page=&limit=&regiao=&categoria=&sazonal=). */
class ListagemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'regiao' => ['sometimes', 'string', 'max:30'],
            'categoria' => ['sometimes', 'string', 'max:40'],
            'sazonal' => ['sometimes', 'in:true,false,1,0'],
        ];
    }

    public function messages(): array
    {
        return [
            'page.integer' => 'O parâmetro page deve ser um número inteiro.',
            'page.min' => 'O parâmetro page deve ser no mínimo 1.',
            'limit.integer' => 'O parâmetro limit deve ser um número inteiro.',
            'limit.min' => 'O parâmetro limit deve ser no mínimo 1.',
            'limit.max' => 'O parâmetro limit deve ser no máximo 100.',
            'sazonal.in' => 'O parâmetro sazonal deve ser true ou false.',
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

    public function sazonal(): ?bool
    {
        return $this->has('sazonal') ? $this->boolean('sazonal') : null;
    }
}
