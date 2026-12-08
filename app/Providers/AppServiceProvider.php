<?php

namespace App\Providers;

use App\Services\Ai\AiManager;
use App\Services\Sql\SqlValidator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiManager::class);
        $this->app->singleton(SqlValidator::class, fn () => new SqlValidator(
            null,
            (int) config('querybi.sql.max_length'),
            (int) config('querybi.sql.max_rows'),
        ));
    }

    public function boot(): void
    {
        Paginator::useTailwind();
    }
}
