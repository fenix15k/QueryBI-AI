<?php

namespace App\Console\Commands;

use App\Services\Ai\AiManager;
use Illuminate\Console\Command;

class AiCheck extends Command
{
    protected $signature = 'querybi:ai-check {--driver= : anthropic u openai (por defecto, el de AI_DRIVER)}';

    protected $description = 'Verifica con una llamada real que la clave y el modelo de IA configurados funcionan';

    public function handle(AiManager $ai): int
    {
        $r = $ai->ping($this->option('driver') ?: null);

        if (! $r['ok']) {
            $this->error("✘ {$r['provider']}: {$r['error']}");

            return self::FAILURE;
        }

        $this->info("✔ {$r['provider']} · {$r['model']} · {$r['latency_ms']} ms · {$r['tokens']} tokens · respuesta: «{$r['reply']}»");

        return self::SUCCESS;
    }
}
