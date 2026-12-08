<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExperimentRun extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['system_prompt', 'user_prompt', 'raw_response'];

    protected function casts(): array
    {
        return [
            'is_valid' => 'boolean',
            'is_executed' => 'boolean',
            'is_correct' => 'boolean',
            'temperature' => 'float',
            'cost_usd' => 'float',
        ];
    }

    public function experiment(): BelongsTo
    {
        return $this->belongsTo(Experiment::class);
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(ExperimentCase::class, 'experiment_case_id');
    }
}
