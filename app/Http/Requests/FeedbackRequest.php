<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Valoración 👍/👎 de una consulta ya ejecutada. */
class FeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la propiedad de la consulta se comprueba en el controlador
    }

    public function rules(): array
    {
        return [
            'feedback' => ['required', 'in:correct,incorrect'],
            'feedback_comment' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['feedback' => 'valoración', 'feedback_comment' => 'comentario'];
    }
}
