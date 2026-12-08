<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemaColumn extends Model
{
    protected $fillable = ['schema_table_id', 'name', 'data_type', 'is_primary', 'is_nullable', 'description', 'is_enabled', 'position'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'is_nullable' => 'boolean', 'is_enabled' => 'boolean'];
    }

    public function schemaTable(): BelongsTo
    {
        return $this->belongsTo(SchemaTable::class, 'schema_table_id');
    }
}
