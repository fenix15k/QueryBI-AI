<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Alta (POST) y edición (PUT) de experimentos. */
class ExperimentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:160', Rule::unique('experiments', 'name')->ignore($this->route('experiment')?->id)],
            'research_question' => ['required', 'string', 'min:10', 'max:2000'],
            'hypothesis' => ['nullable', 'string', 'max:2000'],
            'data_source_id' => ['required', 'integer', 'exists:data_sources,id'],
            'approaches' => ['required', 'array', 'min:2'],
            'approaches.*' => ['distinct', Rule::in(array_keys(config('querybi.approaches')))],
            'temperature' => ['required', 'numeric', 'between:0,1'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'approaches.min' => 'Seleccione al menos dos enfoques para poder compararlos.',
            'name.unique' => 'Ya existe un experimento con ese nombre.',
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'notes' => 'notas'];
    }
}
