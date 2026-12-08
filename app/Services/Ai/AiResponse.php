<?php

namespace App\Services\Ai;

/** Respuesta normalizada de un proveedor de IA. */
class AiResponse
{
    public function __construct(
        public string $text,
        public int $inputTokens,
        public int $outputTokens,
        public int $latencyMs,
        public string $provider,
        public string $model,
    ) {
    }
}
