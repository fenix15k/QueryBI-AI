<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExperimentCase extends Model
{
    public const DIFFICULTIES = ['easy' => 'Fácil', 'medium' => 'Media', 'hard' => 'Difícil'];

    protected $guarded = ['id'];

    public function experiment(): BelongsTo
    {
        return $this->belongsTo(Experiment::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(ExperimentRun::class);
    }
}
