@extends('layouts.app')
@section('title', 'Historial')
@section('heading', 'Historial de consultas')
@section('actions')<a href="{{ route('queries.export') }}" class="btn btn-ghost btn-sm">Exportar CSV</a>@endsection

@section('content')
<form method="GET" class="card card-pad mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
    <div class="lg:col-span-2"><label class="label">Buscar en la pregunta</label><input class="input" name="q" value="{{ request('q') }}" placeholder="ventas, clientes…"></div>
    <div><label class="label">Estado</label>
        <select class="select" name="status"><option value="">Todos</option>@foreach ($statuses as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div><label class="label">Fuente</label>
        <select class="select" name="source"><option value="">Todas</option>@foreach ($sources as $s)<option value="{{ $s->id }}" @selected(request('source') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    <div><label class="label">Desde</label><input class="input" type="date" name="from" value="{{ request('from') }}"></div>
    <div><label class="label">Hasta</label><input class="input" type="date" name="to" value="{{ request('to') }}"></div>
    @if (auth()->user()->isAdmin())
        <div><label class="label">Usuario</label>
            <select class="select" name="user"><option value="">Todos</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user') == $u->id)>{{ $u->name }}</option>@endforeach</select></div>
        <div><label class="label">Enfoque</label>
            <select class="select" name="approach"><option value="">Todos</option>@foreach ($approaches as $k => $a)<option value="{{ $k }}" @selected(request('approach') === $k)>{{ $a['label'] }}</option>@endforeach<option value="manual" @selected(request('approach') === 'manual')>SQL manual</option></select></div>
    @endif
    <div class="flex items-end gap-2 lg:col-span-2"><button class="btn btn-dark">Filtrar</button><a href="{{ route('queries.index') }}" class="btn btn-ghost">Limpiar</a></div>
</form>

<div class="card overflow-hidden">
    <div class="scroll-x">
        <table class="tbl">
            <thead><tr><th>#</th><th>Pregunta</th><th>Fuente</th>@if (auth()->user()->isAdmin())<th>Usuario</th>@endif<th>Estado</th><th class="num">Filas</th><th class="num">Tiempo</th><th>Valoración</th><th>Fecha</th><th><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
            @forelse ($queries as $q)
                <tr>
                    <td class="text-ink-400">{{ $q->id }}</td>
                    <td class="max-w-sm"><a class="font-medium text-ink-900 hover:text-brand-600" href="{{ route('queries.show', $q) }}">{{ \Illuminate\Support\Str::limit($q->question, 100) }}</a>
                        @if ($q->approach === 'manual')<span class="badge badge-info ml-1">SQL manual</span>@endif</td>
                    <td>{{ $q->dataSource?->name }}</td>
                    @if (auth()->user()->isAdmin())<td>{{ $q->user?->name }}</td>@endif
                    <td>@include('partials.status', ['status' => $q->status, 'label' => $q->statusLabel()])</td>
                    <td class="num">{{ $q->row_count }}</td>
                    <td class="num whitespace-nowrap">{{ number_format(($q->ai_ms ?? 0) + ($q->exec_ms ?? 0)) }} ms</td>
                    <td>{!! $q->feedback === 'correct' ? '👍' : ($q->feedback === 'incorrect' ? '👎' : '<span class="text-ink-300">—</span>') !!}</td>
                    <td class="whitespace-nowrap text-ink-500">{{ $q->created_at->format('d/m/Y H:i') }}</td>
                    <td><form method="POST" action="{{ route('queries.destroy', $q) }}" onsubmit="return confirm('¿Eliminar la consulta #{{ $q->id }} del historial?')">@csrf @method('DELETE')<button class="text-xs font-medium text-red-600 hover:underline" aria-label="Eliminar consulta {{ $q->id }}">Eliminar</button></form></td>
                </tr>
            @empty
                <tr><td colspan="10" class="py-12 text-center text-ink-500">No hay consultas con esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-ink-100 px-4 py-3">{{ $queries->links() }}</div>
</div>
@endsection
