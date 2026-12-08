<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Pregunta en lenguaje natural que se traducirá a SQL (web /ajax y API /api/v1). */
class AskQueryRequest extends FormRequest
{
    public function authorize(): bool
    {
        // La autenticación la exige el middleware; el acceso a la fuente se comprueba en el controlador.
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('question'))) {
            $this->merge(['question' => trim(preg_replace('/\s+/u', ' ', $this->input('question')))]);
        }
    }

    public function rules(): array
    {
        return [
            'data_source_id' => ['required', 'integer', 'exists:data_sources,id'],
            'question' => ['required', 'string', 'min:3', 'max:'.config('querybi.sql.max_question_length')],
            'approach' => ['nullable', Rule::in(array_keys(config('querybi.approaches')))],
            'parent_id' => ['nullable', 'integer', 'exists:queries,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'question.min' => 'Escriba una pregunta un poco más completa (mínimo :min caracteres).',
            'question.max' => 'La pregunta es demasiado larga (máximo :max caracteres).',
        ];
    }
}
