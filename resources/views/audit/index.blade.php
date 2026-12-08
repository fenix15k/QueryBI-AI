@extends('layouts.app')
@section('title', 'Auditoría')
@section('heading', 'Registro de auditoría')

@section('content')
<form method="GET" class="card card-pad mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
    <div><label class="label">Acción (prefijo)</label><input class="input" name="action" value="{{ request('action') }}" list="actions" placeholder="query., source., user.…"><datalist id="actions">@foreach ($actions as $a)<option value="{{ $a }}">@endforeach</datalist></div>
    <div><label class="label">Usuario</label><select class="select" name="user"><option value="">Todos</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user') == $u->id)>{{ $u->name }}</option>@endforeach</select></div>
    <div><label class="label">Desde</label><input class="input" type="date" name="from" value="{{ request('from') }}"></div>
    <div><label class="label">Hasta</label><input class="input" type="date" name="to" value="{{ request('to') }}"></div>
    <div class="flex items-end gap-2"><button class="btn btn-dark">Filtrar</button><a href="{{ route('audit.index') }}" class="btn btn-ghost">Limpiar</a></div>
</form>
<div class="card overflow-hidden">
    <div class="scroll-x">
        <table class="tbl">
            <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Entidad</th><th>IP</th><th>Detalle</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td class="whitespace-nowrap text-ink-500">{{ $l->created_at->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $l->user?->name ?? '—' }}</td>
                    <td><span class="badge {{ str_contains($l->action, 'failed') || str_contains($l->action, 'deleted') || str_contains($l->action, 'error') ? 'badge-bad' : (str_starts_with($l->action, 'query.') ? 'badge-info' : 'badge-mute') }}">{{ $l->action }}</span></td>
                    <td class="font-mono text-xs">{{ $l->entity_type ? $l->entity_type.' #'.$l->entity_id : '—' }}</td>
                    <td class="font-mono text-xs text-ink-500">{{ $l->ip }}</td>
                    <td class="max-w-xs truncate font-mono text-xs text-ink-500" title="{{ json_encode($l->metadata, JSON_UNESCAPED_UNICODE) }}">{{ $l->metadata ? json_encode($l->metadata, JSON_UNESCAPED_UNICODE) : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-ink-500">Sin registros.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-ink-100 px-4 py-3">{{ $logs->links() }}</div>
</div>
@endsection
