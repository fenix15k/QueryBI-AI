<?php

namespace App\Http\Requests;

use App\Models\ExperimentCase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Caso de evaluación (pregunta + SQL de referencia). El SQL se valida además contra el esquema en el controlador. */
class ExperimentCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'min:5', 'max:600'],
            'expected_sql' => ['required', 'string', 'max:4000'],
            'difficulty' => ['required', Rule::in(array_keys(ExperimentCase::DIFFICULTIES))],
            'category' => ['nullable', 'string', 'max:60'],
        ];
    }
}
