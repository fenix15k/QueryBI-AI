<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Datos personales del propio usuario (nombre y correo). El rol nunca se acepta aquí. */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120', 'regex:'.UserRequest::NAME_REGEX],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($this->user()?->id)],
        ];
    }

    public function messages(): array
    {
        return ['name.regex' => 'El nombre solo puede contener letras, espacios, punto, apóstrofo y guion.'];
    }
}
