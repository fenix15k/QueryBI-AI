<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Cliente para cualquier API compatible con /chat/completions (OpenAI, Gemini, Groq, OpenRouter, Ollama...). */
class OpenAiClient implements AiClient
{
    public function __construct(private array $config, private array $defaults)
    {
    }

    public function provider(): string
    {
        return 'openai';
    }

    public function model(): string
    {
        return $this->config['model'];
    }

    public function complete(string $system, string $user, array $options = []): AiResponse
    {
        if (empty($this->config['api_key'])) {
            throw new AiException('Falta OPENAI_API_KEY en el archivo .env.');
        }

        $payload = [
            'model' => $this->model(),
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ];
        if ($this->config['send_temperature'] ?? true) {
            $payload['temperature'] = $options['temperature'] ?? $this->defaults['temperature'];
        }

        $start = microtime(true);
        try {
            $response = Http::withToken($this->config['api_key'])
                ->timeout($this->defaults['timeout'])
                ->retry(2, 800, fn ($e) => $e instanceof ConnectionException || ($e->response?->status() ?? 0) >= 500 || ($e->response?->status() ?? 0) === 429, throw: false)
                ->post(rtrim($this->config['base_url'], '/').'/chat/completions', $payload);
        } catch (ConnectionException $e) {
            throw new AiException('No se pudo conectar con el proveedor de IA: '.$e->getMessage());
        }

        $ms = (int) round((microtime(true) - $start) * 1000);

        if ($response->failed()) {
            $msg = $response->json('error.message') ?? $response->body();
            throw new AiException('El proveedor de IA respondió con error ('.$response->status().'): '.mb_substr((string) $msg, 0, 300));
        }

        return new AiResponse(
            text: (string) $response->json('choices.0.message.content', ''),
            inputTokens: (int) $response->json('usage.prompt_tokens', 0),
            outputTokens: (int) $response->json('usage.completion_tokens', 0),
            latencyMs: $ms,
            provider: $this->provider(),
            model: $this->model(),
        );
    }
}
