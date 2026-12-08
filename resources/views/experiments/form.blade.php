@extends('layouts.app')
@section('title', $experiment->exists ? 'Editar experimento' : 'Nuevo experimento')
@section('heading', $experiment->exists ? 'Editar experimento' : 'Nuevo experimento')

@section('content')
<form method="POST" action="{{ $experiment->exists ? route('experiments.update', $experiment) : route('experiments.store') }}" class="card card-pad mx-auto max-w-3xl space-y-5" x-data="{ src: '{{ old('data_source_id', $experiment->data_source_id ?? $sources->first()?->id) }}', demo: @js($sources->where('is_demo', true)->pluck('id')->map(fn ($i) => (string) $i)->values()) }">
    @csrf
    @if ($experiment->exists) @method('PUT') @endif

    @if ($hasRuns)
        <div class="rounded-lg border border-signal-300 bg-signal-400/10 px-4 py-3 text-sm text-signal-600">
            Este experimento ya tiene ejecuciones: puede cambiar el nombre, la pregunta, la hipótesis y las notas, pero <b>no</b> la fuente, los enfoques ni la temperatura (los resultados dejarían de ser comparables).
        </div>
    @endif

    <div><label class="label" for="name">Nombre del experimento</label><input class="input" id="name" name="name" value="{{ old('name', $experiment->name) }}" required minlength="3" maxlength="160"><x-field-error name="name" /></div>
    <div><label class="label" for="rq">Pregunta de investigación</label><textarea class="textarea" id="rq" name="research_question" rows="3" required minlength="10" maxlength="2000">{{ old('research_question', $experiment->research_question) }}</textarea><x-field-error name="research_question" /></div>
    <div><label class="label" for="hy">Hipótesis</label><textarea class="textarea" id="hy" name="hypothesis" rows="2" maxlength="2000">{{ old('hypothesis', $experiment->hypothesis) }}</textarea><x-field-error name="hypothesis" /></div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label" for="ds">Fuente de datos</label>
            <select class="select" id="ds" name="data_source_id" x-model="src" @disabled($hasRuns)>@foreach ($sources as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
            @if ($hasRuns)<input type="hidden" name="data_source_id" value="{{ $experiment->data_source_id }}">@endif
            <x-field-error name="data_source_id" /></div>
        <div><label class="label" for="temp">Temperatura del modelo</label><input class="input" id="temp" type="number" step="0.1" min="0" max="1" name="temperature" value="{{ old('temperature', $experiment->temperature ?? 0) }}" required @readonly($hasRuns)>
            <p class="mt-1 text-xs text-ink-500">Entre 0 y 1. Use 0 para resultados reproducibles.</p><x-field-error name="temperature" /></div>
    </div>

    <div>
        <div class="label">Enfoques a comparar <span class="font-normal text-ink-400">(mínimo 2; el primero actúa como línea base)</span></div>
        <div class="space-y-2">
            @php $selected = old('approaches', $experiment->exists ? ($experiment->approaches ?? []) : ['baseline', 'schema_basic', 'schema_full', 'schema_fewshot']); @endphp
            @foreach ($approaches as $k => $a)
                <label class="flex items-start gap-3 rounded-lg border border-ink-100 px-3 py-2.5 text-sm">
                    <input type="checkbox" name="approaches[]" value="{{ $k }}" class="mt-1 rounded border-ink-300" @checked(in_array($k, $selected)) @disabled($hasRuns)>
                    @if ($hasRuns && in_array($k, $selected))<input type="hidden" name="approaches[]" value="{{ $k }}">@endif
                    <span><b class="text-ink-900">{{ $a['label'] }}</b><br><span class="text-xs text-ink-500">{{ $a['description'] }}</span></span>
                </label>
            @endforeach
        </div>
        <x-field-error name="approaches" />
    </div>

    @unless ($experiment->exists)
        <label class="flex items-center gap-2 text-sm" x-show="demo.includes(src)"><input type="checkbox" name="load_demo_cases" value="1" class="rounded border-ink-300" checked> Cargar los 40 casos de evaluación de la base de ejemplo</label>
    @endunless

    <div><label class="label" for="notes">Notas de diseño (variables controladas, criterios, etc.)</label><textarea class="textarea" id="notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $experiment->notes) }}</textarea><x-field-error name="notes" /></div>
    <div class="flex gap-3"><button class="btn btn-primary">{{ $experiment->exists ? 'Guardar cambios' : 'Crear experimento' }}</button><a href="{{ $experiment->exists ? route('experiments.show', $experiment) : route('experiments.index') }}" class="btn btn-ghost">Cancelar</a></div>
</form>
@endsection
