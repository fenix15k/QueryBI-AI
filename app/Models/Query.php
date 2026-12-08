<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de una consulta en lenguaje natural: guarda TODO lo necesario para reproducirla
 * (prompt, modelo, temperatura, hash del esquema, SQL generado, validación y resultado).
 */
class Query extends Model
{
    public const STATUS_SUCCESS = 'success';
    public const STATUS_NO_SQL = 'no_sql';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXEC_ERROR = 'exec_error';
    public const STATUS_AI_ERROR = 'ai_error';

    public const STATUS_LABELS = [
        'pending' => 'Pendiente',
        'success' => 'Exitosa',
        'no_sql' => 'Sin SQL',
        'rejected' => 'Rechazada por validación',
        'exec_error' => 'Error de ejecución',
        'ai_error' => 'Error de IA',
    ];

    protected $guarded = ['id'];

    protected $hidden = ['system_prompt', 'user_prompt', 'raw_response'];

    protected function casts(): array
    {
        return [
            'validation' => 'array',
            'tables_used' => 'array',
            'columns' => 'array',
            'rows' => 'array',
            'truncated' => 'boolean',
            'temperature' => 'float',
            'cost_usd' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Query::class, 'parent_id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function approachLabel(): string
    {
        return config("querybi.approaches.{$this->approach}.label", $this->approach === 'manual' ? 'SQL editado manualmente' : $this->approach);
    }
}
