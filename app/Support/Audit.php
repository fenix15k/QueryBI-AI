<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Registro de auditoría: quién hizo qué, cuándo y desde dónde. */
class Audit
{
    public static function log(string $action, ?Model $entity = null, array $metadata = [], ?int $userId = null): void
    {
        try {
            $request = request();
            AuditLog::create([
                'user_id' => $userId ?? Auth::id(),
                'action' => $action,
                'entity_type' => $entity ? class_basename($entity) : null,
                'entity_id' => $entity?->getKey(),
                'ip' => $request?->ip(),
                'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
                'metadata' => $metadata ?: null,
            ]);
        } catch (\Throwable $e) {
            // La auditoría nunca debe romper la operación principal.
            report($e);
        }
    }
}
