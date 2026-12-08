<?php

namespace App\Services\Sql;

use App\Models\DataSource;
use App\Models\Query;
use App\Models\User;
use App\Support\Audit;

/**
 * Flujo completo de una consulta en lenguaje natural:
 *   pregunta → prompt (según enfoque) → IA → SQL → validación → ejecución (solo lectura) → registro.
 * Todo queda guardado en la tabla `queries` para poder reproducir y auditar.
 */
class TextToSqlService
{
    public function __construct(
        private SqlGenerator $generator,
        private SqlValidator $validator,
        private QueryExecutor $executor,
        private SchemaProvider $schemas,
    ) {
    }

    public function ask(User $user, DataSource $source, string $question, string $approach, ?Query $previous = null): Query
    {
        $schema = $this->schemas->forSource($source);

        $query = Query::create([
            'user_id' => $user->id,
            'data_source_id' => $source->id,
            'parent_id' => $previous?->id,
            'question' => $question,
            'approach' => $approach,
            'status' => 'pending',
        ]);

        $gen = $this->generator->generate($source, $approach, $question, $previous, null, $schema);

        $query->fill([
            'provider' => $gen->provider,
            'model' => $gen->model,
            'temperature' => $gen->temperature,
            'system_prompt' => $gen->systemPrompt,
            'user_prompt' => $gen->userPrompt,
            'raw_response' => $gen->raw,
            'schema_hash' => $gen->schemaHash,
            'ai_ms' => $gen->aiMs,
            'input_tokens' => $gen->inputTokens,
            'output_tokens' => $gen->outputTokens,
            'cost_usd' => $gen->costUsd,
            'explanation' => $gen->explanation,
            'chart_hint' => $gen->chart,
            'generated_sql' => $gen->sql !== '' ? $gen->sql : null,
        ]);

        if ($gen->error !== null) {
            $query->fill(['status' => Query::STATUS_AI_ERROR, 'error_message' => $gen->error])->save();
            Audit::log('query.ai_error', $query, ['source' => $source->name], $user->id);

            return $query;
        }

        if ($gen->sql === '') {
            $query->fill(['status' => Query::STATUS_NO_SQL, 'error_message' => $gen->explanation ?: 'La IA no generó una consulta SQL.'])->save();
            Audit::log('query.no_sql', $query, [], $user->id);

            return $query;
        }

        $this->validateAndRun($query, $source, $gen->sql, $schema);
        Audit::log('query.'.$query->status, $query, ['source' => $source->name, 'approach' => $approach, 'rows' => $query->row_count], $user->id);

        return $query;
    }

    /** El usuario edita el SQL generado y lo vuelve a ejecutar (sin IA, con la misma validación). */
    public function runManual(User $user, Query $parent, string $sql): Query
    {
        $source = $parent->dataSource;
        $schema = $this->schemas->forSource($source);

        $query = Query::create([
            'user_id' => $user->id,
            'data_source_id' => $source->id,
            'parent_id' => $parent->id,
            'question' => $parent->question,
            'approach' => 'manual',
            'schema_hash' => SchemaProvider::hash($schema),
            'generated_sql' => $sql,
            'explanation' => 'SQL editado manualmente por el usuario.',
            'chart_hint' => $parent->chart_hint,
            'status' => 'pending',
        ]);

        $this->validateAndRun($query, $source, $sql, $schema);
        Audit::log('query.manual_'.$query->status, $query, ['parent' => $parent->id], $user->id);

        return $query;
    }

    /** Valida un SQL sin ejecutarlo (endpoint /sql/validate). */
    public function validateOnly(DataSource $source, string $sql): ValidationResult
    {
        return $this->validator->validate($sql, SchemaProvider::validatorSchema($this->schemas->forSource($source)));
    }

    private function validateAndRun(Query $query, DataSource $source, string $sql, array $schema): void
    {
        $validation = $this->validator->validate($sql, SchemaProvider::validatorSchema($schema));
        $query->fill([
            'validation' => $validation->toArray(),
            'tables_used' => $validation->tables,
            'final_sql' => $validation->sql ?: null,
        ]);

        if (! $validation->ok()) {
            $query->fill([
                'status' => Query::STATUS_REJECTED,
                'error_message' => implode(' ', $validation->errors),
            ])->save();

            return;
        }

        try {
            $result = $this->executor->run($source, $validation->sql);
        } catch (ExecutionException $e) {
            $query->fill([
                'status' => Query::STATUS_EXEC_ERROR,
                'error_message' => $e->getMessage(),
                'exec_ms' => $e->ms,
            ])->save();

            return;
        }

        $store = (int) config('querybi.sql.store_rows');
        $query->fill([
            'status' => Query::STATUS_SUCCESS,
            'columns' => $result->columns,
            'rows' => array_slice($result->rows, 0, $store),
            'row_count' => $result->rowCount(),
            'truncated' => $result->truncated || $result->rowCount() > $store,
            'exec_ms' => $result->ms,
        ])->save();
    }
}
