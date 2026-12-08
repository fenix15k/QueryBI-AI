<?php

namespace App\Services\Experiments;

use App\Models\Experiment;
use App\Models\ExperimentCase;
use App\Models\ExperimentRun;
use App\Services\Sql\ExecutionException;
use App\Services\Sql\QueryExecutor;
use App\Services\Sql\SchemaProvider;
use App\Services\Sql\SqlGenerator;
use App\Services\Sql\SqlValidator;

/**
 * Ejecuta UN caso con UN enfoque y guarda todo lo necesario para reproducirlo:
 * prompt completo, respuesta cruda, modelo, temperatura, hash del esquema, tiempos, tokens y costo.
 */
class ExperimentRunner
{
    public function __construct(
        private SqlGenerator $generator,
        private SqlValidator $validator,
        private QueryExecutor $executor,
        private SchemaProvider $schemas,
        private ResultComparer $comparer,
    ) {
    }

    public function runCase(Experiment $experiment, ExperimentCase $case, string $approach): ExperimentRun
    {
        $source = $experiment->dataSource;
        $schema = $this->schemas->forSource($source);

        $run = new ExperimentRun([
            'experiment_id' => $experiment->id,
            'experiment_case_id' => $case->id,
            'approach' => $approach,
            'temperature' => $experiment->temperature,
            'schema_hash' => SchemaProvider::hash($schema),
            'error_type' => 'none',
        ]);

        // 1) Resultado de referencia (gold). Si falla, el caso queda excluido de las métricas.
        try {
            $expected = $this->executor->run($source, $case->expected_sql, 5000);
        } catch (ExecutionException $e) {
            $run->fill(['error_type' => 'gold_error', 'error_message' => 'SQL de referencia inválido: '.$e->getMessage()])->save();

            return $run;
        }

        // 2) Generación con IA
        $gen = $this->generator->generate($source, $approach, $case->question, null, (float) $experiment->temperature, $schema);
        $run->fill([
            'provider' => $gen->provider,
            'model' => $gen->model,
            'system_prompt' => $gen->systemPrompt,
            'user_prompt' => $gen->userPrompt,
            'raw_response' => $gen->raw,
            'generated_sql' => $gen->sql !== '' ? $gen->sql : null,
            'ai_ms' => $gen->aiMs,
            'input_tokens' => $gen->inputTokens,
            'output_tokens' => $gen->outputTokens,
            'cost_usd' => $gen->costUsd,
        ]);

        if ($gen->error !== null) {
            $run->fill(['error_type' => 'ai_error', 'error_message' => $gen->error])->save();

            return $run;
        }
        if ($gen->sql === '') {
            $run->fill(['error_type' => 'no_sql', 'error_message' => $gen->explanation ?: 'La IA no devolvió SQL.'])->save();

            return $run;
        }

        // 3) Validación
        $validation = $this->validator->validate($gen->sql, SchemaProvider::validatorSchema($schema));
        $run->final_sql = $validation->sql ?: null;
        if (! $validation->ok()) {
            $run->fill(['error_type' => 'validation', 'error_message' => implode(' ', $validation->errors)])->save();

            return $run;
        }
        $run->is_valid = true;

        // 4) Ejecución
        try {
            $actual = $this->executor->run($source, $validation->sql, 5000);
        } catch (ExecutionException $e) {
            $run->fill(['error_type' => 'execution', 'error_message' => $e->getMessage(), 'exec_ms' => $e->ms])->save();

            return $run;
        }
        $run->fill(['is_executed' => true, 'exec_ms' => $actual->ms, 'rows_returned' => $actual->rowCount()]);

        // 5) Comparación con la referencia
        if ($this->comparer->equivalent($expected->rows, $actual->rows)) {
            $run->is_correct = true;
        } else {
            $run->fill([
                'error_type' => 'wrong_result',
                'error_message' => 'Esperadas '.$expected->rowCount().' filas × '.count($expected->columns).' columnas; obtenidas '.$actual->rowCount().' × '.count($actual->columns).'.',
            ]);
        }
        $run->save();

        return $run;
    }
}
