<?php

namespace App\Http\Requests;

use App\Models\SchemaColumn;
use Illuminate\Foundation\Http\FormRequest;

/** Relación manual entre dos campos del esquema de una fuente. */
class RelationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'from_column_id' => ['required', 'integer', 'exists:schema_columns,id', 'different:to_column_id'],
            'to_column_id' => ['required', 'integer', 'exists:schema_columns,id'],
        ];
    }

    public function messages(): array
    {
        return ['from_column_id.different' => 'Los dos campos de la relación deben ser distintos.'];
    }

    public function attributes(): array
    {
        return ['from_column_id' => 'campo de origen', 'to_column_id' => 'campo de destino'];
    }

    /** Ambos campos deben pertenecer a la fuente de la ruta (evita enlazar esquemas ajenos). */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $ids = SchemaColumn::whereIn('schema_table_id', $this->route('source')->tables()->pluck('id'))->pluck('id')->all();
            foreach (['from_column_id', 'to_column_id'] as $k) {
                if (! in_array((int) $this->input($k), $ids, true)) {
                    $validator->errors()->add($k, 'Los campos deben pertenecer a esta fuente.');
                }
            }
        });
    }
}
