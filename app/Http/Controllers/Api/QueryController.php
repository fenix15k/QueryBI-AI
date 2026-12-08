<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AskQueryRequest;
use App\Http\Requests\RerunQueryRequest;
use App\Http\Requests\ValidateSqlRequest;
use App\Models\DataSource;
use App\Models\Query;
use App\Services\Sql\TextToSqlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API REST/JSON. Se expone en dos sitios con la misma lógica:
 *   /api/v1/...   autenticación por token Bearer (integraciones)
 *   /ajax/...     autenticación por sesión (la propia interfaz web)
 */
class QueryController extends Controller
{
    public function __construct(private TextToSqlService $service)
    {
    }

    public function ask(AskQueryRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = $request->user();
        $source = DataSource::findOrFail($data['data_source_id']);
        abort_unless($user->canUseSource($source), 403, 'No tiene acceso a esta fuente de datos.');

        $parent = null;
        if (! empty($data['parent_id'])) {
            $parent = Query::findOrFail($data['parent_id']);
            abort_unless($parent->user_id === $user->id || $user->isAdmin(), 403);
            abort_unless($parent->data_source_id === $source->id, 422, 'La consulta de seguimiento pertenece a otra fuente.');
        }

        // Solo el administrador puede forzar un enfoque distinto al predeterminado (experimentación).
        $approach = $user->isAdmin() && ! empty($data['approach']) ? $data['approach'] : config('querybi.default_approach');

        $query = $this->service->ask($user, $source, $data['question'], $approach, $parent);

        return response()->json($this->present($query, true), $query->status === 'ai_error' ? 502 : 200);
    }

    public function rerun(RerunQueryRequest $request, Query $query): JsonResponse
    {
        abort_unless($query->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
        abort_unless($request->user()->canUseSource($query->dataSource), 403);

        $data = $request->validated();
        $new = $this->service->runManual($request->user(), $query, $data['sql']);

        return response()->json($this->present($new, true));
    }

    public function validateSql(ValidateSqlRequest $request): JsonResponse
    {
        $data = $request->validated();
        $source = DataSource::findOrFail($data['data_source_id']);
        abort_unless($request->user()->canUseSource($source), 403);

        return response()->json($this->service->validateOnly($source, $data['sql'])->toArray());
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $page = Query::query()
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->latest()->paginate(min($request->integer('per_page', 15), 50));

        return response()->json([
            'data' => $page->getCollection()->map(fn ($q) => $this->present($q, false))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function show(Request $request, Query $query): JsonResponse
    {
        abort_unless($query->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        return response()->json($this->present($query, true));
    }

    private function present(Query $q, bool $withRows): array
    {
        $out = [
            'id' => $q->id,
            'data_source_id' => $q->data_source_id,
            'question' => $q->question,
            'approach' => $q->approach,
            'status' => $q->status,
            'status_label' => $q->statusLabel(),
            'error' => $q->error_message,
            'explanation' => $q->explanation,
            'chart' => $q->chart_hint,
            'sql' => $q->final_sql ?: $q->generated_sql,
            'generated_sql' => $q->generated_sql,
            'validation' => $q->validation,
            'tables_used' => $q->tables_used,
            'row_count' => $q->row_count,
            'truncated' => $q->truncated,
            'timing' => ['ai_ms' => $q->ai_ms, 'exec_ms' => $q->exec_ms],
            'usage' => ['model' => $q->model, 'input_tokens' => $q->input_tokens, 'output_tokens' => $q->output_tokens, 'cost_usd' => $q->cost_usd],
            'feedback' => $q->feedback,
            'created_at' => $q->created_at?->toIso8601String(),
        ];
        if ($withRows) {
            $out['columns'] = $q->columns;
            $out['rows'] = $q->rows;
        }

        return $out;
    }
}
