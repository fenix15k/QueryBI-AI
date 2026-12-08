<?php

namespace Tests\Support;

use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\AiManager;
use App\Services\Ai\AiResponse;

/** AiManager de pruebas: devuelve una respuesta fija (o lanza un error) sin llamar a ningún proveedor. */
class FakeAiManager extends AiManager
{
    public function __construct(private ?string $text = null, private ?string $error = null)
    {
    }

    public function client(?string $driver = null): AiClient
    {
        $text = $this->text;
        $error = $this->error;

        return new class($text, $error) implements AiClient {
            public function __construct(private ?string $text, private ?string $error)
            {
            }

            public function provider(): string
            {
                return 'fake';
            }

            public function model(): string
            {
                return 'fake-model';
            }

            public function complete(string $system, string $user, array $options = []): AiResponse
            {
                if ($this->error) {
                    throw new AiException($this->error);
                }

                return new AiResponse($this->text ?? '', 120, 30, 5, 'fake', 'fake-model');
            }
        };
    }
}
