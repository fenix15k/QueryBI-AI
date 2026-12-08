<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Alta y edición de fuentes de datos MySQL. */
class DataSourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120', Rule::unique('data_sources', 'name')->ignore($this->route('source')?->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'host' => ['required', 'string', 'max:190', 'regex:/^[A-Za-z0-9.\-_]+$/'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'database' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9_$\-]+$/'],
            'username' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9_.@\-]+$/'],
            'password' => ['nullable', 'string', 'max:190'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'host.regex' => 'El servidor solo admite letras, números, punto, guion y guion bajo.',
            'database.regex' => 'El nombre de la base de datos contiene caracteres no permitidos.',
            'username.regex' => 'El usuario solo admite letras, números, punto, guion, guion bajo y arroba.',
        ];
    }

    /** Datos listos para guardar (el driver siempre es MySQL). */
    public function payload(): array
    {
        return array_merge($this->validated(), ['driver' => 'mysql', 'is_active' => $this->boolean('is_active')]);
    }
}
