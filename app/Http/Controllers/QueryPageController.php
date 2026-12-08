<?php

namespace App\Http\Controllers;

use App\Http\Requests\FeedbackRequest;
use App\Models\Query;
use App\Support\Audit;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Páginas web: consultar, historial, detalle, feedback y exportación CSV. */
class QueryPageController extends Controller
{
    public function create(Request $request)
    {
        $sources = $request->user()->accessibleSources()->get(['id', 'name', 'description']);
        $parent = null;
        if ($request->filled('followup')) {
            $parent = $this->authorizeQuery($request, Query::findOrFail($request->integer('followup')));
        }

        return view('queries.create', [
            'sources' => $sources,
            'approaches' => config('querybi.approaches'),
            'defaultApproach' => config('querybi.default_approach'),
            'parent' => $parent,
            'selectedSource' => $parent?->data_source_id ?? $request->integer('source'),
        ]);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $q = Query::query()->with(['user:id,name', 'dataSource:id,name'])
            ->when(! $user->isAdmin(), fn ($x) => $x->where('user_id', $user->id))
            ->when($request->filled('status'), fn ($x) => $x->where('status', $request->input('status')))
            ->when($request->filled('source'), fn ($x) => $x->where('data_source_id', $request->integer('source')))
            ->when($request->filled('approach'), fn ($x) => $x->where('approach', $request->input('approach')))
            ->when($request->filled('q'), fn ($x) => $x->where('question', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $request->input('q')).'%'))
            ->when($request->filled('from'), fn ($x) => $x->whereDate('created_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($x) => $x->whereDate('created_at', '<=', $request->input('to')))
            ->when($user->isAdmin() && $request->filled('user'), fn ($x) => $x->where('user_id', $request->integer('user')))
            ->latest();

        return view('queries.index', [
            'queries' => $q->paginate(15)->withQueryString(),
            'sources' => $user->accessibleSources()->get(['id', 'name']),
            'statuses' => Query::STATUS_LABELS,
            'approaches' => config('querybi.approaches'),
            'users' => $user->isAdmin() ? \App\Models\User::orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    public function show(Request $request, Query $query)
    {
        $this->authorizeQuery($request, $query);
        $query->load(['user:id,name', 'dataSource:id,name', 'parent:id,question']);
        $query->makeVisible(['system_prompt', 'user_prompt', 'raw_response']);

        return view('queries.show', ['query' => $query, 'showPrompt' => $request->user()->isAdmin() || $query->user_id === $request->user()->id]);
    }

    public function feedback(FeedbackRequest $request, Query $query)
    {
        $this->authorizeQuery($request, $query);
        $query->update($request->validated());

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'feedback' => $query->feedback]);
        }

        return back()->with('status', 'Gracias por tu valoración.');
    }

    /** Elimina una consulta del historial (su autor o un administrador). Las consultas de seguimiento quedan sin padre. */
    public function destroy(Request $request, Query $query)
    {
        $this->authorizeQuery($request, $query);
        Audit::log('query.deleted', $query, ['question' => mb_substr($query->question, 0, 120), 'status' => $query->status]);
        $query->delete();

        return redirect()->route('queries.index')->with('status', 'Consulta eliminada del historial.');
    }

    public function csv(Request $request, Query $query): StreamedResponse
    {
        $this->authorizeQuery($request, $query);
        abort_unless($query->status === 'success', 404);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para Excel
            fputcsv($out, array_map([$this, 'safeCell'], $query->columns ?? []));
            foreach ($query->rows ?? [] as $row) {
                fputcsv($out, array_map([$this, 'safeCell'], $row));
            }
            fclose($out);
        }, 'consulta-'.$query->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportHistory(Request $request): StreamedResponse
    {
        $user = $request->user();
        $rows = Query::query()->with(['user:id,name', 'dataSource:id,name'])
            ->when(! $user->isAdmin(), fn ($x) => $x->where('user_id', $user->id))
            ->latest()->limit(5000)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['id', 'fecha', 'usuario', 'fuente', 'enfoque', 'modelo', 'pregunta', 'sql', 'estado', 'filas', 'ms_ia', 'ms_sql', 'tokens_in', 'tokens_out', 'costo_usd', 'valoracion']);
            foreach ($rows as $q) {
                fputcsv($out, array_map([$this, 'safeCell'], [
                    $q->id, $q->created_at, $q->user?->name, $q->dataSource?->name, $q->approach, $q->model, $q->question,
                    $q->final_sql ?: $q->generated_sql, $q->status, $q->row_count, $q->ai_ms, $q->exec_ms,
                    $q->input_tokens, $q->output_tokens, $q->cost_usd, $q->feedback,
                ]));
            }
            fclose($out);
        }, 'historial-consultas.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function authorizeQuery(Request $request, Query $query): Query
    {
        abort_unless($request->user()->isAdmin() || $query->user_id === $request->user()->id, 403);

        return $query;
    }

    /** Evita la inyección de fórmulas al abrir el CSV en Excel. */
    private function safeCell(mixed $v): mixed
    {
        if (is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$v;
        }

        return $v;
    }
}
