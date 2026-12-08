<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemaRelation extends Model
{
    protected $fillable = ['data_source_id', 'from_column_id', 'to_column_id', 'is_inferred'];

    protected function casts(): array
    {
        return ['is_inferred' => 'boolean'];
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(SchemaColumn::class, 'from_column_id')->with('schemaTable');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(SchemaColumn::class, 'to_column_id')->with('schemaTable');
    }
}
