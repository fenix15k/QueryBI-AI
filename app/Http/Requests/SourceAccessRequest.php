<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Usuarios con acceso a una fuente de datos. */
class SourceAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return ['users' => ['nullable', 'array'], 'users.*' => ['integer', 'distinct', 'exists:users,id']];
    }
}
