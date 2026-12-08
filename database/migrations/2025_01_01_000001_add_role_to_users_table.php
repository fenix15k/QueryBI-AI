<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('analyst')->after('password')->index();
            $table->boolean('is_active')->default(true)->after('role');
            $table->string('api_token_hash', 64)->nullable()->unique()->after('is_active');
            $table->timestamp('api_token_last_used_at')->nullable()->after('api_token_hash');
            $table->timestamp('last_login_at')->nullable()->after('api_token_last_used_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active', 'api_token_hash', 'api_token_last_used_at', 'last_login_at']);
        });
    }
};
