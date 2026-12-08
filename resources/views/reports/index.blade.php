@extends('layouts.app')
@section('title', 'Reportes')
@section('heading', 'Reportes de uso')
@section('actions')
    <div class="flex gap-2"><a href="{{ route('queries.export') }}" class="btn btn-ghost btn-sm">Exportar historial (CSV)</a><button onclick="window.print()" class="btn btn-ghost btn-sm">Imprimir / PDF</button></div>
@endsection

@php
    $ok = (int) ($byStatus['success'] ?? 0);
    $rate = $total ? round($ok / $total * 100, 1) : 0;
    $fok = (int) ($totals->fok ?? 0); $fbad = (int) ($totals->fbad ?? 0);
    $rated = $fok + $fbad;
@endphp

@section('content')
<form method="GET" class="card card-pad mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 no-print">
    <div><label class="label">Desde</label><input class="input" type="date" name="from" value="{{ $filters['from'] }}"></div>
    <div><label class="label">Hasta</label><input class="input" type="date" name="to" value="{{ $filters['to'] }}"></div>
    <div><label class="label">Fuente</label><select class="select" name="source"><option value="">Todas</option>@foreach ($sources as $s)<option value="{{ $s->id }}" @selected($filters['source'] == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    @if (auth()->user()->isAdmin())
        <div><label class="label">Usuario</label><select class="select" name="user"><option value="">Todos</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected($filters['user'] == $u->id)>{{ $u->name }}</option>@endforeach</select></div>
    @endif
    <div class="flex items-end"><button class="btn btn-dark w-full">Aplicar</button></div>
</form>

<p class="mb-4 text-sm text-ink-500">Periodo: {{ \Carbon\Carbon::parse($filters['from'])->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($filters['to'])->format('d/m/Y') }}</p>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
    @foreach ([
        ['Consultas', number_format($total)],
        ['Tasa de éxito', $rate.' %'],
        ['Tiempo IA (media)', number_format((float) ($totals->ai ?? 0)).' ms'],
        ['Tiempo SQL (media)', number_format((float) ($totals->ex ?? 0)).' ms'],
        ['Tokens', number_format((int) ($totals->tin ?? 0) + (int) ($totals->tout ?? 0))],
        ['Costo estimado', 'US$ '.number_format((float) ($totals->cost ?? 0), 3)],
    ] as [$l, $v])
        <div class="card card-pad"><div class="text-xs font-semibold uppercase tracking-wide text-ink-500">{{ $l }}</div><div class="mt-2 text-2xl font-semibold tabular-nums text-ink-900">{{ $v }}</div></div>
    @endforeach
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="card card-pad lg:col-span-2"><h2 class="mb-3 text-sm font-semibold text-ink-900">Consultas por día</h2><div class="h-64"><canvas id="rpDay"></canvas></div></div>
    <div class="card card-pad">
        <h2 class="text-sm font-semibold text-ink-900">Calidad percibida</h2>
        <p class="mt-1 text-xs text-ink-500">Valoraciones 👍/👎 de los usuarios sobre las respuestas.</p>
        @if ($rated)
            <div class="mt-4 text-4xl font-semibold text-brand-600">{{ round($fok / $rated * 100) }} %</div>
            <div class="text-sm text-ink-500">de las {{ $rated }} respuestas valoradas son correctas</div>
            <div class="mt-4 flex h-3 overflow-hidden rounded-full bg-ink-100"><div class="bg-brand-500" style="width: {{ $fok / $rated * 100 }}%"></div><div class="bg-red-400" style="width: {{ $fbad / $rated * 100 }}%"></div></div>
            <div class="mt-2 flex justify-between text-xs text-ink-500"><span>👍 {{ $fok }}</span><span>👎 {{ $fbad }}</span></div>
        @else
            <p class="mt-6 text-sm text-ink-500">Aún no hay valoraciones.</p>
        @endif
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <div class="card overflow-hidden">
        <div class="border-b border-ink-100 px-5 py-4"><h2 class="text-sm font-semibold text-ink-900">Por estado</h2></div>
        <table class="tbl"><thead><tr><th>Estado</th><th class="num">Consultas</th><th class="num">%</th></tr></thead><tbody>
            @forelse ($byStatus as $st => $n)<tr><td>@include('partials.status', ['status' => $st, 'label' => $statusLabels[$st] ?? $st])</td><td class="num">{{ $n }}</td><td class="num">{{ $total ? round($n / $total * 100, 1) : 0 }} %</td></tr>@empty<tr><td colspan="3" class="py-6 text-center text-ink-500">Sin datos.</td></tr>@endforelse
        </tbody></table>
    </div>
    <div class="card overflow-hidden">
        <div class="border-b border-ink-100 px-5 py-4"><h2 class="text-sm font-semibold text-ink-900">Tablas más consultadas</h2></div>
        <table class="tbl"><thead><tr><th>Tabla</th><th class="num">Consultas</th></tr></thead><tbody>
            @forelse ($tables as $t => $n)<tr><td class="font-mono text-xs">{{ $t }}</td><td class="num">{{ $n }}</td></tr>@empty<tr><td colspan="2" class="py-6 text-center text-ink-500">Sin datos.</td></tr>@endforelse
        </tbody></table>
    </div>
    <div class="card overflow-hidden">
        <div class="border-b border-ink-100 px-5 py-4"><h2 class="text-sm font-semibold text-ink-900">Por fuente de datos</h2></div>
        <table class="tbl"><thead><tr><th>Fuente</th><th class="num">Consultas</th><th class="num">Éxito</th></tr></thead><tbody>
            @forelse ($bySource as $r)<tr><td>{{ $r->name }}</td><td class="num">{{ $r->n }}</td><td class="num">{{ $r->n ? round($r->ok / $r->n * 100) : 0 }} %</td></tr>@empty<tr><td colspan="3" class="py-6 text-center text-ink-500">Sin datos.</td></tr>@endforelse
        </tbody></table>
    </div>
    <div class="card overflow-hidden">
        <div class="border-b border-ink-100 px-5 py-4"><h2 class="text-sm font-semibold text-ink-900">Por enfoque de IA</h2></div>
        <table class="tbl"><thead><tr><th>Enfoque</th><th class="num">Consultas</th><th class="num">Éxito</th><th class="num">👍</th><th class="num">👎</th></tr></thead><tbody>
            @forelse ($byApproach as $r)<tr><td>{{ config("querybi.approaches.{$r->approach}.label", $r->approach === 'manual' ? 'SQL manual' : $r->approach) }}</td><td class="num">{{ $r->n }}</td><td class="num">{{ $r->n ? round($r->ok / $r->n * 100) : 0 }} %</td><td class="num">{{ (int) $r->fok }}</td><td class="num">{{ (int) $r->fbad }}</td></tr>@empty<tr><td colspan="5" class="py-6 text-center text-ink-500">Sin datos.</td></tr>@endforelse
        </tbody></table>
    </div>
    @if (auth()->user()->isAdmin())
        <div class="card overflow-hidden">
            <div class="border-b border-ink-100 px-5 py-4"><h2 class="text-sm font-semibold text-ink-900">Usuarios más activos</h2></div>
            <table class="tbl"><thead><tr><th>Usuario</th><th class="num">Consultas</th><th class="num">Éxito</th><th class="num">Costo</th></tr></thead><tbody>
                @forelse ($byUser as $r)<tr><td>{{ $r->name }}</td><td class="num">{{ $r->n }}</td><td class="num">{{ $r->n ? round($r->ok / $r->n * 100) : 0 }} %</td><td class="num">US$ {{ number_format((float) $r->cost, 3) }}</td></tr>@empty<tr><td colspan="4" class="py-6 text-center text-ink-500">Sin datos.</td></tr>@endforelse
            </tbody></table>
        </div>
    @endif
    <div class="card overflow-hidden">
        <div class="border-b border-ink-100 px-5 py-4"><h2 class="text-sm font-semibold text-ink-900">Errores más frecuentes</h2></div>
        <table class="tbl"><thead><tr><th>Mensaje</th><th class="num">Veces</th></tr></thead><tbody>
            @forelse ($topErrors as $r)<tr><td class="text-xs">{{ \Illuminate\Support\Str::limit($r->error_message, 140) }}</td><td class="num">{{ $r->n }}</td></tr>@empty<tr><td colspan="2" class="py-6 text-center text-ink-500">Sin errores en el periodo. 🎉</td></tr>@endforelse
        </tbody></table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const perDay = @json($perDay);
    new Chart(document.getElementById('rpDay'), { type: 'bar',
        data: { labels: perDay.map(d => d.d.slice(5)), datasets: [
            { label: 'Exitosas', data: perDay.map(d => Number(d.ok)), backgroundColor: '#0f8a7e', borderRadius: 4, stack: 's' },
            { label: 'Con problemas', data: perDay.map(d => d.n - d.ok), backgroundColor: '#f59e0b', borderRadius: 4, stack: 's' } ] },
        options: { responsive: true, maintainAspectRatio: false, scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } }, plugins: { legend: { position: 'bottom' } } } });
</script>
@endpush
