@extends('layouts.app')
@section('title', 'Experimentos')
@section('heading', 'Experimentos de investigación')
@section('actions')<a href="{{ route('experiments.create') }}" class="btn btn-primary btn-sm">Nuevo experimento</a>@endsection

@section('content')
<div class="mb-5 rounded-lg border border-ink-100 bg-white px-5 py-4 text-sm text-ink-600">
    Aquí se compara, con los <b>mismos casos</b>, cómo cambia la precisión de la IA según el contexto que recibe (línea base vs. esquema vs. esquema con descripciones vs. ejemplos). La corrección se mide ejecutando el SQL de referencia y el generado, y comparando resultados.
</div>
<div class="grid gap-5 md:grid-cols-2">
    @forelse ($experiments as $e)
        <a href="{{ route('experiments.show', $e) }}" class="card card-pad block hover:border-brand-300">
            <h2 class="font-semibold text-ink-900">{{ $e->name }}</h2>
            <p class="mt-1 line-clamp-3 text-sm text-ink-500">{{ $e->research_question }}</p>
            <div class="mt-3 flex flex-wrap gap-1.5">@foreach ($e->approaches as $a)<span class="badge badge-mute">{{ config("querybi.approaches.$a.label", $a) }}</span>@endforeach</div>
            <div class="mt-3 flex gap-5 text-sm text-ink-600"><span><b class="text-ink-900">{{ $e->cases_count }}</b> casos</span><span><b class="text-ink-900">{{ $e->runs_count }}</b> ejecuciones</span><span>{{ $e->dataSource?->name }}</span></div>
        </a>
    @empty
        <div class="card card-pad text-center text-ink-500 md:col-span-2">No hay experimentos. <a class="font-semibold text-brand-600" href="{{ route('experiments.create') }}">Cree el primero</a>.</div>
    @endforelse
</div>
@endsection
