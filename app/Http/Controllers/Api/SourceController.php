<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DataSource;
use App\Services\Sql\SchemaProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SourceController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $u = $request->user();

        return response()->json(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role]);
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->accessibleSources()->get(['id', 'name', 'description', 'last_synced_at']),
        ]);
    }

    public function schema(Request $request, DataSource $source, SchemaProvider $schemas): JsonResponse
    {
        abort_unless($request->user()->canUseSource($source), 403, 'No tiene acceso a esta fuente de datos.');

        return response()->json($schemas->forSource($source));
    }
}
