<?php

namespace App\Services\Sql;

use App\Models\DataSource;
use App\Models\Query;
use App\Services\Ai\AiException;
use App\Services\Ai\AiManager;

/** Genera SQL con IA para una pregunta, según el enfoque. Lo comparten la app y el experimento. */
class SqlGenerator
{
    public function __construct(
        private AiManager $ai,
        private PromptBuilder $prompts,
        private SqlResponseParser $parser,
        private SchemaProvider $schemas,
    ) {
    }

    public function generate(
        DataSource $source,
        string $approach,
        string $question,
        ?Query $previous = null,
        ?float $temperature = null,
        ?array $schema = null,
    ): GenerationResult {
        $schema ??= $this->schemas->forSource($source);
        $temperature ??= $this->ai->defaultTemperature();

        $prompt = $this->prompts->build(
            approach: $approach,
            question: $question,
            schema: $schema,
            contextNotes: $source->context_notes,
            examples: (array) ($source->few_shot_examples ?? []),
            previous: $previous ? ['question' => $previous->question, 'sql' => $previous->final_sql ?: $previous->generated_sql] : null,
        );

        $result = new GenerationResult(
            systemPrompt: $prompt['system'],
            userPrompt: $prompt['user'],
            temperature: $temperature,
            schemaHash: SchemaProvider::hash($schema),
        );

        try {
            $client = $this->ai->client();
            $result->provider = $client->provider();
            $result->model = $client->model();
            $resp = $client->complete($prompt['system'], $prompt['user'], ['temperature' => $temperature]);
        } catch (AiException $e) {
            $result->error = $e->getMessage();

            return $result;
        }

        $parsed = $this->parser->parse($resp->text);
        $result->raw = $resp->text;
        $result->sql = $parsed['sql'];
        $result->explanation = $parsed['explanation'];
        $result->chart = $parsed['chart'];
        $result->inputTokens = $resp->inputTokens;
        $result->outputTokens = $resp->outputTokens;
        $result->aiMs = $resp->latencyMs;
        $result->costUsd = $this->ai->cost($resp->inputTokens, $resp->outputTokens);

        return $result;
    }
}
