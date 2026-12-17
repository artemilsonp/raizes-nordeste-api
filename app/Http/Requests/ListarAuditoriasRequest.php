<?php

namespace App\Http\Requests;

use App\Domain\Exceptions\FiltroInvalidoException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/** Filtros de GET /auditorias: ?acao=&entidade=&entidadeId=&usuarioId=&de=&ate=&page=&limit= */
class ListarAuditoriasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'acao' => ['sometimes', 'string', 'max:60'],
            'entidade' => ['sometimes', 'string', 'max:60'],
            'entidadeId' => ['sometimes', 'integer', 'min:1'],
            'usuarioId' => ['sometimes', 'integer', 'min:1'],
            'de' => ['sometimes', 'date_format:Y-m-d'],
            'ate' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:de'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'acao.max' => 'O filtro acao deve ter no máximo 60 caracteres.',
            'entidade.max' => 'O filtro entidade deve ter no máximo 60 caracteres.',
            'entidadeId.integer' => 'O filtro entidadeId deve ser um número inteiro.',
            'entidadeId.min' => 'O filtro entidadeId deve ser no mínimo 1.',
            'usuarioId.integer' => 'O filtro usuarioId deve ser um número inteiro.',
            'usuarioId.min' => 'O filtro usuarioId deve ser no mínimo 1.',
            'de.date_format' => 'O filtro de deve estar no formato AAAA-MM-DD.',
            'ate.date_format' => 'O filtro ate deve estar no formato AAAA-MM-DD.',
            'ate.after_or_equal' => 'O filtro ate não pode ser anterior ao filtro de.',
            'page.integer' => 'O parâmetro page deve ser um número inteiro.',
            'page.min' => 'O parâmetro page deve ser no mínimo 1.',
            'limit.integer' => 'O parâmetro limit deve ser um número inteiro.',
            'limit.min' => 'O parâmetro limit deve ser no mínimo 1.',
            'limit.max' => 'O parâmetro limit deve ser no máximo 100.',
        ];
    }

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

    /** @return array{acao: ?string, entidade: ?string, entidadeId: ?int, usuarioId: ?int, de: ?string, ate: ?string} */
    public function filtros(): array
    {
        return [
            'acao' => $this->query('acao'),
            'entidade' => $this->query('entidade'),
            'entidadeId' => $this->has('entidadeId') ? (int) $this->query('entidadeId') : null,
            'usuarioId' => $this->has('usuarioId') ? (int) $this->query('usuarioId') : null,
            'de' => $this->query('de'),
            'ate' => $this->query('ate'),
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
