<?php

namespace App\Services\Ai;

/** Resuelve el cliente de IA configurado y calcula el costo estimado. */
class AiManager
{
    public function client(?string $driver = null): AiClient
    {
        $cfg = config('querybi.ai');
        $driver ??= $cfg['driver'];

        return match ($driver) {
            'anthropic' => new AnthropicClient($cfg['anthropic'], $cfg),
            'openai' => new OpenAiClient($cfg['openai'], $cfg),
            default => throw new AiException("Driver de IA no soportado: {$driver}. Use 'anthropic' u 'openai'."),
        };
    }

    /**
     * Comprobación real de la integración: envía una petición mínima al proveedor configurado.
     * Consume una cantidad insignificante de tokens. Nunca devuelve claves ni cabeceras.
     *
     * @return array{ok:bool, provider:string, model?:string, latency_ms?:int, tokens?:int, reply?:string, error?:string}
     */
    public function ping(?string $driver = null): array
    {
        $driver ??= (string) config('querybi.ai.driver');

        try {
            $client = $this->client($driver);
            $r = $client->complete('Responde únicamente con la palabra OK.', 'ping', ['max_tokens' => 16, 'temperature' => 0]);

            return [
                'ok' => true,
                'provider' => $client->provider(),
                'model' => $client->model(),
                'latency_ms' => $r->latencyMs,
                'tokens' => $r->inputTokens + $r->outputTokens,
                'reply' => mb_substr(trim($r->text), 0, 40),
            ];
        } catch (AiException $e) {
            return ['ok' => false, 'provider' => $driver, 'error' => $e->getMessage()];
        }
    }

    public function defaultTemperature(): float
    {
        return (float) config('querybi.ai.temperature');
    }

    public function cost(int $inputTokens, int $outputTokens): float
    {
        $cfg = config('querybi.ai');

        return round(
            ($inputTokens / 1_000_000) * $cfg['price_input_per_mtok'] + ($outputTokens / 1_000_000) * $cfg['price_output_per_mtok'],
            6
        );
    }
}
