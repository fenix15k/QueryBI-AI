<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validación de un SQL sin ejecutarlo. */
class ValidateSqlRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data_source_id' => ['required', 'integer', 'exists:data_sources,id'],
            'sql' => ['required', 'string', 'max:'.config('querybi.sql.max_length')],
        ];
    }
}
