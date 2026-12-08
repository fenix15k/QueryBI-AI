<?php

namespace App\Http\Controllers;

use App\Services\Ai\AiManager;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;

/** Prueba de la integración con la IA desde la interfaz (solo administrador). */
class AiStatusController extends Controller
{
    public function test(AiManager $ai): JsonResponse
    {
        $result = $ai->ping();
        Audit::log('ai.tested', null, ['ok' => $result['ok'], 'provider' => $result['provider'], 'model' => $result['model'] ?? null]);

        return response()->json($result, $result['ok'] ? 200 : 502);
    }
}
