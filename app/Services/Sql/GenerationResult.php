<?php

namespace App\Services\Sql;

class GenerationResult
{
    public ?string $provider = null;
    public ?string $model = null;
    public ?string $raw = null;
    public string $sql = '';
    public string $explanation = '';
    public string $chart = 'table';
    public int $inputTokens = 0;
    public int $outputTokens = 0;
    public int $aiMs = 0;
    public float $costUsd = 0.0;
    /** Mensaje de error del proveedor de IA (null si todo fue bien). */
    public ?string $error = null;

    public function __construct(
        public string $systemPrompt,
        public string $userPrompt,
        public float $temperature,
        public string $schemaHash,
    ) {
    }
}
