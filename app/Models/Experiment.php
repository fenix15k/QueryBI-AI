<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Experiment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['approaches' => 'array', 'temperature' => 'float'];
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cases(): HasMany
    {
        return $this->hasMany(ExperimentCase::class)->orderBy('position')->orderBy('id');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(ExperimentRun::class);
    }
}
