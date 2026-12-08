<?php

namespace App\Models;

use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use PDO;

class DataSource extends Model
{
    protected $fillable = [
        'name', 'description', 'driver', 'host', 'port', 'database', 'username', 'password',
        'context_notes', 'few_shot_examples', 'is_active', 'is_demo', 'created_by',
    ];

    /** Las credenciales nunca se serializan (ni en JSON ni en la API). */
    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'few_shot_examples' => 'array',
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function tables(): HasMany
    {
        return $this->hasMany(SchemaTable::class)->orderBy('name');
    }

    public function relations(): HasMany
    {
        return $this->hasMany(SchemaRelation::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function queries(): HasMany
    {
        return $this->hasMany(Query::class);
    }

    public function connectionName(): string
    {
        return 'datasource_'.$this->getKey();
    }

    /** @return array<string,mixed> */
    public function connectionConfig(): array
    {
        return [
            'driver' => 'mysql',
            'host' => $this->host,
            'port' => $this->port,
            'database' => $this->database,
            'username' => $this->username,
            'password' => $this->password ?? '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'options' => [PDO::ATTR_TIMEOUT => 5],
        ];
    }

    /** Conexión dinámica (se reconstruye en cada uso para reflejar cambios de credenciales). */
    public function connection(): Connection
    {
        $name = $this->connectionName();
        config(["database.connections.{$name}" => $this->connectionConfig()]);
        DB::purge($name);

        return DB::connection($name);
    }
}
