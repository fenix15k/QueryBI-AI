<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Alta (POST) y edición (PUT) de usuarios por el administrador. */
class UserRequest extends FormRequest
{
    /** Letras (con tildes), espacios, punto, apóstrofo y guion: rechaza dígitos, símbolos y HTML en nombres. */
    public const NAME_REGEX = "/^[\\p{L}\\p{M}\\s.'’\\-]+$/u";

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $editing = $this->route('user');

        return [
            'name' => ['required', 'string', 'min:2', 'max:120', 'regex:'.self::NAME_REGEX],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($editing?->id)],
            // Al crear es obligatoria; al editar, en blanco conserva la actual.
            'password' => [$editing ? 'nullable' : 'required', 'max:72', Password::min(8)->letters()->numbers()],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'sources' => ['nullable', 'array'],
            'sources.*' => ['integer', 'distinct', 'exists:data_sources,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'El nombre solo puede contener letras, espacios, punto, apóstrofo y guion.',
            'password.max' => 'La contraseña no puede superar los 72 caracteres.',
        ];
    }
}
