<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('experiments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->text('research_question');
            $table->text('hypothesis')->nullable();
            $table->foreignId('data_source_id')->constrained()->cascadeOnDelete();
            $table->json('approaches');
            $table->decimal('temperature', 3, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('experiment_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('experiment_id')->constrained()->cascadeOnDelete();
            $table->text('question');
            $table->text('expected_sql');
            $table->string('difficulty', 10)->default('medium'); // easy|medium|hard
            $table->string('category', 60)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('experiment_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('experiment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('experiment_case_id')->constrained('experiment_cases')->cascadeOnDelete();
            $table->string('approach', 30);
            $table->string('provider', 30)->nullable();
            $table->string('model', 80)->nullable();
            $table->decimal('temperature', 3, 2)->nullable();
            $table->string('schema_hash', 40)->nullable();
            $table->longText('system_prompt')->nullable();
            $table->longText('user_prompt')->nullable();
            $table->longText('raw_response')->nullable();
            $table->text('generated_sql')->nullable();
            $table->text('final_sql')->nullable();
            $table->boolean('is_valid')->default(false);      // pasó el validador
            $table->boolean('is_executed')->default(false);   // se ejecutó sin error
            $table->boolean('is_correct')->default(false);    // mismo resultado que el SQL de referencia
            $table->string('error_type', 20)->default('none'); // none|ai_error|no_sql|validation|execution|wrong_result
            $table->text('error_message')->nullable();
            $table->unsignedInteger('rows_returned')->nullable();
            $table->unsignedInteger('ai_ms')->nullable();
            $table->unsignedInteger('exec_ms')->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->decimal('cost_usd', 10, 6)->nullable();
            $table->timestamps();

            $table->index(['experiment_id', 'approach']);
            $table->index(['experiment_case_id', 'approach']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('experiment_runs');
        Schema::dropIfExists('experiment_cases');
        Schema::dropIfExists('experiments');
    }
};
