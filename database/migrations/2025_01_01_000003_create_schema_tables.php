<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schema_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_source_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
            $table->unique(['data_source_id', 'name']);
        });

        Schema::create('schema_columns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schema_table_id')->constrained('schema_tables')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('data_type', 80);
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_nullable')->default(true);
            $table->text('description')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['schema_table_id', 'name']);
        });

        Schema::create('schema_relations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_source_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_column_id')->constrained('schema_columns')->cascadeOnDelete();
            $table->foreignId('to_column_id')->constrained('schema_columns')->cascadeOnDelete();
            $table->boolean('is_inferred')->default(false); // true = detectada de las FK reales
            $table->timestamps();
            $table->unique(['from_column_id', 'to_column_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schema_relations');
        Schema::dropIfExists('schema_columns');
        Schema::dropIfExists('schema_tables');
    }
};
