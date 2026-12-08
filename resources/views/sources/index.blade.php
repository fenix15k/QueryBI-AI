@extends('layouts.app')
@section('title', 'Fuentes de datos')
@section('heading', 'Fuentes de datos')
@section('actions')
<div x-data="{ busy: false, msg: '', ok: null, async probe() {
        this.busy = true; this.msg = 'Probando la IA…'; this.ok = null;
        try {
            const r = await fetch(@js(route('ai.test')), { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
            const d = await r.json();
            this.ok = !!d.ok;
            this.msg = d.ok ? d.provider + ' · ' + d.model + ' · ' + d.latency_ms + ' ms' : (d.error || d.message || 'Error al probar la IA.');
        } catch (_) { this.ok = false; this.msg = 'No se pudo probar la IA.'; }
        this.busy = false;
    } }" class="flex items-center gap-3">
    <span x-show="msg" x-text="msg" class="text-xs" :class="ok === false ? 'text-red-600' : (ok ? 'text-brand-600' : 'text-ink-500')"></span>
    <button type="button" class="btn btn-sm" :disabled="busy" @click="probe()">Probar IA</button>
    <a href="{{ route('sources.create') }}" class="btn btn-primary btn-sm">Nueva fuente</a>
</div>
@endsection

@section('content')
<div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
    @forelse ($sources as $s)
        <a href="{{ route('sources.show', $s) }}" class="card card-pad block transition hover:border-brand-300 hover:shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-base font-semibold text-ink-900">{{ $s->name }}</h2>
                <div class="flex gap-1">
                    @if ($s->is_demo)<span class="badge badge-info">Demo</span>@endif
                    <span class="badge {{ $s->is_active ? 'badge-ok' : 'badge-mute' }}">{{ $s->is_active ? 'Activa' : 'Inactiva' }}</span>
                </div>
            </div>
            <p class="mt-1 line-clamp-2 text-sm text-ink-500">{{ $s->description ?: 'Sin descripción.' }}</p>
            <div class="mt-4 font-mono text-xs text-ink-500">{{ $s->username }}&#64;{{ $s->host }}:{{ $s->port }}/{{ $s->database }}</div>
            <div class="mt-3 flex gap-5 text-sm text-ink-600">
                <span><b class="text-ink-900">{{ $s->tables_count }}</b> tablas</span>
                <span><b class="text-ink-900">{{ $s->users_count }}</b> usuarios</span>
                <span><b class="text-ink-900">{{ $s->queries_count }}</b> consultas</span>
            </div>
        </a>
    @empty
        <div class="card card-pad md:col-span-2 xl:col-span-3 text-center text-ink-500">Todavía no hay fuentes. <a class="font-semibold text-brand-600" href="{{ route('sources.create') }}">Registre la primera</a>.</div>
    @endforelse
</div>
@endsection
