<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Reglas de negocio y ejemplos few-shot de una fuente de datos. */
class SourceContextRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'context_notes' => ['nullable', 'string', 'max:4000'],
            'examples' => ['nullable', 'array', 'max:10'],
            'examples.*.question' => ['nullable', 'string', 'max:300'],
            'examples.*.sql' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['examples' => 'ejemplos', 'examples.*.question' => 'pregunta del ejemplo', 'examples.*.sql' => 'SQL del ejemplo'];
    }

    /** Un ejemplo con solo la mitad rellenada es un error del usuario, no algo que descartar en silencio. */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            foreach ((array) $this->input('examples', []) as $i => $e) {
                if (filled($e['question'] ?? null) xor filled($e['sql'] ?? null)) {
                    $validator->errors()->add("examples.$i", 'Cada ejemplo necesita la pregunta y su SQL (o déjelo vacío).');
                }
            }
        });
    }
}
