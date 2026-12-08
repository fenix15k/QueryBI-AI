<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('data_source_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('queries')->nullOnDelete();
            $table->text('question');
            $table->string('approach', 30);
            $table->string('provider', 30)->nullable();
            $table->string('model', 80)->nullable();
            $table->decimal('temperature', 3, 2)->nullable();
            $table->longText('system_prompt')->nullable();
            $table->longText('user_prompt')->nullable();
            $table->longText('raw_response')->nullable();
            $table->text('generated_sql')->nullable();   // tal como lo devolvió la IA (o el usuario)
            $table->text('final_sql')->nullable();       // normalizado y con LIMIT, el que se ejecutó
            $table->text('explanation')->nullable();
            $table->string('chart_hint', 12)->nullable();
            $table->json('validation')->nullable();
            $table->json('tables_used')->nullable();
            $table->string('status', 20)->default('pending'); // pending|success|no_sql|rejected|exec_error|ai_error
            $table->text('error_message')->nullable();
            $table->json('columns')->nullable();
            $table->longText('rows')->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->boolean('truncated')->default(false);
            $table->unsignedInteger('ai_ms')->nullable();
            $table->unsignedInteger('exec_ms')->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->decimal('cost_usd', 10, 6)->nullable();
            $table->string('schema_hash', 40)->nullable();
            $table->string('feedback', 12)->nullable(); // correct|incorrect
            $table->text('feedback_comment')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['data_source_id', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queries');
    }
};
