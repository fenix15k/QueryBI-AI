<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Cliente de la API de mensajes de Anthropic (Claude). */
class AnthropicClient implements AiClient
{
    public function __construct(private array $config, private array $defaults)
    {
    }

    public function provider(): string
    {
        return 'anthropic';
    }

    public function model(): string
    {
        return $this->config['model'];
    }

    public function complete(string $system, string $user, array $options = []): AiResponse
    {
        if (empty($this->config['api_key'])) {
            throw new AiException('Falta ANTHROPIC_API_KEY en el archivo .env.');
        }

        $start = microtime(true);
        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->config['api_key'],
                'anthropic-version' => $this->config['version'],
                'content-type' => 'application/json',
            ])
                ->timeout($this->defaults['timeout'])
                ->retry(2, 800, fn ($e) => $e instanceof ConnectionException || ($e->response?->status() ?? 0) >= 500 || ($e->response?->status() ?? 0) === 429, throw: false)
                ->post(rtrim($this->config['base_url'], '/').'/v1/messages', [
                    'model' => $this->model(),
                    'max_tokens' => $options['max_tokens'] ?? $this->defaults['max_tokens'],
                    'temperature' => $options['temperature'] ?? $this->defaults['temperature'],
                    'system' => $system,
                    'messages' => [['role' => 'user', 'content' => $user]],
                ]);
        } catch (ConnectionException $e) {
            throw new AiException('No se pudo conectar con el proveedor de IA: '.$e->getMessage());
        }

        $ms = (int) round((microtime(true) - $start) * 1000);

        if ($response->failed()) {
            $msg = $response->json('error.message') ?? $response->body();
            throw new AiException('El proveedor de IA respondió con error ('.$response->status().'): '.mb_substr((string) $msg, 0, 300));
        }

        $text = '';
        foreach ((array) $response->json('content', []) as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text .= $block['text'];
            }
        }

        return new AiResponse(
            text: $text,
            inputTokens: (int) $response->json('usage.input_tokens', 0),
            outputTokens: (int) $response->json('usage.output_tokens', 0),
            latencyMs: $ms,
            provider: $this->provider(),
            model: $this->model(),
        );
    }
}
