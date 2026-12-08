<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Descripción y estado (habilitada/oculta) de una tabla o campo del esquema. */
class SchemaItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return ['description' => ['nullable', 'string', 'max:500'], 'is_enabled' => ['sometimes', 'boolean']];
    }
}
