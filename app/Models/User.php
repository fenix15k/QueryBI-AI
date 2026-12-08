<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_ANALYST = 'analyst';
    public const ROLES = [self::ROLE_ADMIN => 'Administrador', self::ROLE_ANALYST => 'Analista'];

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token', 'api_token_hash'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'api_token_last_used_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    public function dataSources(): BelongsToMany
    {
        return $this->belongsToMany(DataSource::class)->withTimestamps();
    }

    public function queries(): HasMany
    {
        return $this->hasMany(Query::class);
    }

    /** Fuentes que el usuario puede consultar (el administrador accede a todas las activas). */
    public function accessibleSources()
    {
        $q = DataSource::query()->where('is_active', true)->orderBy('name');
        if (! $this->isAdmin()) {
            $q->whereIn('id', $this->dataSources()->select('data_sources.id'));
        }

        return $q;
    }

    public function canUseSource(DataSource $source): bool
    {
        if (! $source->is_active) {
            return false;
        }

        return $this->isAdmin() || $this->dataSources()->whereKey($source->getKey())->exists();
    }
}
