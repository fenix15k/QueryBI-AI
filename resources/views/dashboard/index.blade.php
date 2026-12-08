@extends('layouts.app')
@section('title', 'Panel')
@section('heading', 'Panel')
@section('actions')<a href="{{ route('queries.create') }}" class="btn btn-primary btn-sm">Nueva consulta</a>@endsection

@section('content')
    @if ($sources === 0)
        <div class="mb-6 rounded-lg border border-signal-300 bg-signal-400/10 px-4 py-3 text-sm text-signal-600">
            Aún no tiene fuentes de datos asignadas. Pida a un administrador que le dé acceso.
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @php
            $cards = [
                ['Consultas', number_format($kpis['total']), 'text-ink-900'],
                ['Tasa de éxito', $kpis['success_rate'].' %', 'text-brand-600'],
                ['Rechazadas por validación', number_format($kpis['rejected']), 'text-signal-600'],
                ['Tiempo medio de IA', number_format($kpis['avg_ai_ms']).' ms', 'text-ink-900'],
                ['Costo estimado', 'US$ '.number_format($kpis['cost'], 3), 'text-ink-900'],
            ];
        @endphp
        @foreach ($cards as [$label, $value, $color])
            <div class="card card-pad">
                <div class="text-xs font-semibold uppercase tracking-wide text-ink-500">{{ $label }}</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums {{ $color }}">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card card-pad lg:col-span-2">
            <h2 class="mb-3 text-sm font-semibold text-ink-900">Consultas de los últimos 14 días</h2>
            <div class="h-64"><canvas id="chartDays"></canvas></div>
        </div>
        <div class="card card-pad">
            <h2 class="mb-3 text-sm font-semibold text-ink-900">Resultado de las consultas</h2>
            <div class="h-64"><canvas id="chartStatus"></canvas></div>
        </div>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4">
            <h2 class="text-sm font-semibold text-ink-900">Consultas recientes</h2>
            <a href="{{ route('queries.index') }}" class="text-sm font-semibold text-brand-600 hover:underline">Ver historial</a>
        </div>
        <div class="scroll-x">
            <table class="tbl">
                <thead><tr><th>Pregunta</th><th>Fuente</th>@if(auth()->user()->isAdmin())<th>Usuario</th>@endif<th>Estado</th><th class="num">Filas</th><th>Fecha</th></tr></thead>
                <tbody>
                @forelse ($recent as $q)
                    <tr>
                        <td class="max-w-md"><a class="font-medium text-ink-900 hover:text-brand-600" href="{{ route('queries.show', $q) }}">{{ \Illuminate\Support\Str::limit($q->question, 90) }}</a></td>
                        <td>{{ $q->dataSource?->name }}</td>
                        @if(auth()->user()->isAdmin())<td>{{ $q->user?->name }}</td>@endif
                        <td>@include('partials.status', ['status' => $q->status, 'label' => $q->statusLabel()])</td>
                        <td class="num">{{ $q->row_count }}</td>
                        <td class="whitespace-nowrap text-ink-500">{{ $q->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-ink-500">Todavía no hay consultas. <a class="font-semibold text-brand-600" href="{{ route('queries.create') }}">Haga la primera</a>.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const days = @json($days);
    new Chart(document.getElementById('chartDays'), {
        type: 'bar',
        data: { labels: days.map(d => d.date.slice(5)), datasets: [
            { label: 'Exitosas', data: days.map(d => d.ok), backgroundColor: '#0f8a7e', borderRadius: 4, stack: 's' },
            { label: 'Con problemas', data: days.map(d => d.total - d.ok), backgroundColor: '#f59e0b', borderRadius: 4, stack: 's' },
        ] },
        options: { responsive: true, maintainAspectRatio: false, scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } }, plugins: { legend: { position: 'bottom' } } }
    });
    const status = @json($byStatus);
    const labels = { success: 'Exitosa', rejected: 'Rechazada', exec_error: 'Error de ejecución', ai_error: 'Error de IA', no_sql: 'Sin SQL', pending: 'Pendiente' };
    const colors = { success: '#0f8a7e', rejected: '#f59e0b', exec_error: '#dc2626', ai_error: '#7c3aed', no_sql: '#7d8c9f', pending: '#cdd5de' };
    const keys = Object.keys(status);
    new Chart(document.getElementById('chartStatus'), {
        type: 'doughnut',
        data: { labels: keys.map(k => labels[k] || k), datasets: [{ data: keys.map(k => status[k]), backgroundColor: keys.map(k => colors[k] || '#999'), borderWidth: 0 }] },
        options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
    });
</script>
@endpush
