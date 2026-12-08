<?php

namespace App\Http\Controllers;

use App\Models\Query;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Reportes de uso: volumen, éxito, tiempos, costo, valoración de usuarios y tablas más consultadas. */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $from = $request->input('from', now()->subDays(29)->toDateString());
        $to = $request->input('to', now()->toDateString());

        $base = fn () => Query::query()
            ->when(! $user->isAdmin(), fn ($q) => $q->where('queries.user_id', $user->id))
            ->when($user->isAdmin() && $request->filled('user'), fn ($q) => $q->where('queries.user_id', $request->integer('user')))
            ->when($request->filled('source'), fn ($q) => $q->where('queries.data_source_id', $request->integer('source')))
            ->whereDate('queries.created_at', '>=', $from)->whereDate('queries.created_at', '<=', $to);

        $total = $base()->count();
        $byStatus = $base()->select('status', DB::raw('COUNT(*) n'))->groupBy('status')->pluck('n', 'status')->all();

        $totals = $base()->selectRaw('AVG(ai_ms) ai, AVG(exec_ms) ex, SUM(input_tokens) tin, SUM(output_tokens) tout, SUM(cost_usd) cost, SUM(feedback = \'correct\') fok, SUM(feedback = \'incorrect\') fbad')->first();

        $perDay = $base()->selectRaw('DATE(created_at) d, COUNT(*) n, SUM(status = \'success\') ok')->groupBy('d')->orderBy('d')->get();

        $byApproach = $base()->selectRaw('approach, COUNT(*) n, SUM(status = \'success\') ok, AVG(ai_ms) ai, SUM(feedback = \'correct\') fok, SUM(feedback = \'incorrect\') fbad')->groupBy('approach')->get();

        $bySource = $base()->join('data_sources', 'data_sources.id', '=', 'queries.data_source_id')
            ->selectRaw('data_sources.name name, COUNT(*) n, SUM(queries.status = \'success\') ok')->groupBy('data_sources.name')->get();

        $byUser = $user->isAdmin()
            ? $base()->join('users', 'users.id', '=', 'queries.user_id')->selectRaw('users.name name, COUNT(*) n, SUM(queries.status = \'success\') ok, SUM(queries.cost_usd) cost')->groupBy('users.name')->orderByDesc('n')->limit(10)->get()
            : collect();

        $tableCounts = [];
        $base()->whereNotNull('tables_used')->latest()->limit(3000)->pluck('tables_used')->each(function ($tables) use (&$tableCounts) {
            foreach ((array) $tables as $t) {
                $tableCounts[$t] = ($tableCounts[$t] ?? 0) + 1;
            }
        });
        arsort($tableCounts);

        $topErrors = $base()->whereIn('status', ['rejected', 'exec_error'])->select('error_message', DB::raw('COUNT(*) n'))->groupBy('error_message')->orderByDesc('n')->limit(5)->get();

        return view('reports.index', [
            'filters' => ['from' => $from, 'to' => $to, 'source' => $request->input('source'), 'user' => $request->input('user')],
            'total' => $total,
            'byStatus' => $byStatus,
            'totals' => $totals,
            'perDay' => $perDay,
            'byApproach' => $byApproach,
            'bySource' => $bySource,
            'byUser' => $byUser,
            'tables' => array_slice($tableCounts, 0, 8, true),
            'topErrors' => $topErrors,
            'sources' => $user->accessibleSources()->get(['id', 'name']),
            'users' => $user->isAdmin() ? User::orderBy('name')->get(['id', 'name']) : collect(),
            'statusLabels' => Query::STATUS_LABELS,
        ]);
    }
}
