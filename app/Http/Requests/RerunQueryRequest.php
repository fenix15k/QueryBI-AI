<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** SQL editado por el usuario para volver a ejecutarlo (se valida de nuevo en el servidor). */
class RerunQueryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['sql' => ['required', 'string', 'max:'.config('querybi.sql.max_length')]];
    }
}
