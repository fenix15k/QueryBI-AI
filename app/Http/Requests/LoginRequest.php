<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Inicio de sesión: solo valida el formato; las credenciales se comprueban en el controlador. */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email:rfc', 'max:190'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }
}
