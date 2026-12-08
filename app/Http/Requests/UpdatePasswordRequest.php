<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** Cambio de contraseña propio. */
class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            // max:72 → bcrypt ignora lo que exceda de 72 bytes; mejor rechazarlo que truncarlo en silencio.
            'password' => ['required', 'confirmed', 'max:72', 'different:current_password', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'password.different' => 'La nueva contraseña debe ser distinta de la actual.',
            'password.max' => 'La contraseña no puede superar los 72 caracteres.',
        ];
    }
}
