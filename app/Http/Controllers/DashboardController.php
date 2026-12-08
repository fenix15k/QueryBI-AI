<?php

namespace App\Http\Controllers;

use App\Models\Query;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $base = Query::query()->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id));

        $total = (clone $base)->count();
        $success = (clone $base)->where('status', 'success')->count();

        $kpis = [
            'total' => $total,
            'success_rate' => $total ? round($success / $total * 100, 1) : 0,
            'avg_ai_ms' => (int) (clone $base)->whereNotNull('ai_ms')->avg('ai_ms'),
            'avg_exec_ms' => (int) (clone $base)->whereNotNull('exec_ms')->avg('exec_ms'),
            'cost' => (float) (clone $base)->sum('cost_usd'),
            'rejected' => (clone $base)->where('status', 'rejected')->count(),
        ];

        $perDay = (clone $base)->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as d, COUNT(*) as n, SUM(status = \'success\') as ok')
            ->groupBy('d')->orderBy('d')->get()->keyBy('d');
        $days = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $days[] = ['date' => $d, 'total' => (int) ($perDay[$d]->n ?? 0), 'ok' => (int) ($perDay[$d]->ok ?? 0)];
        }

        $byStatus = (clone $base)->select('status', DB::raw('COUNT(*) as n'))->groupBy('status')->pluck('n', 'status');

        $recent = (clone $base)->with(['user:id,name', 'dataSource:id,name'])->latest()->limit(8)->get();

        return view('dashboard.index', [
            'kpis' => $kpis,
            'days' => $days,
            'byStatus' => $byStatus,
            'recent' => $recent,
            'sources' => $user->accessibleSources()->count(),
        ]);
    }
}
