<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->text('description')->nullable();
            $table->string('driver', 20)->default('mysql');
            $table->string('host', 190);
            $table->unsignedInteger('port')->default(3306);
            $table->string('database', 120);
            $table->string('username', 120);
            $table->text('password')->nullable(); // cifrado con el cast "encrypted"
            $table->text('context_notes')->nullable();   // reglas de negocio / glosario
            $table->json('few_shot_examples')->nullable(); // [{question, sql}]
            $table->boolean('is_active')->default(true);
            $table->boolean('is_demo')->default(false);
            $table->timestamp('last_synced_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('data_source_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_source_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['data_source_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_source_user');
        Schema::dropIfExists('data_sources');
    }
};
