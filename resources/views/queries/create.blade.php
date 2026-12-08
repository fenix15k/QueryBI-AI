@extends('layouts.app')
@section('title', 'Consultar')
@section('heading', 'Consultar en lenguaje natural')

@section('content')
<div class="grid gap-6 xl:grid-cols-[1fr_20rem]">
    <div class="min-w-0 space-y-6">
        <form id="askForm" class="card card-pad space-y-4" autocomplete="off">
            @if ($parent)
                <div class="flex items-start gap-3 rounded-lg border border-signal-300 bg-signal-400/10 px-4 py-3 text-sm">
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold text-signal-600">Pregunta de seguimiento</div>
                        <div class="mt-0.5 text-ink-700">Se usará como contexto: «{{ \Illuminate\Support\Str::limit($parent->question, 120) }}»</div>
                    </div>
                    <a href="{{ route('queries.create') }}" class="text-xs font-semibold text-ink-500 hover:text-ink-900">Quitar</a>
                </div>
                <input type="hidden" id="parentId" value="{{ $parent->id }}">
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="source">Fuente de datos</label>
                    <select id="source" class="select" required>
                        @forelse ($sources as $s)
                            <option value="{{ $s->id }}" @selected($selectedSource == $s->id)>{{ $s->name }}</option>
                        @empty
                            <option value="">Sin fuentes asignadas</option>
                        @endforelse
                    </select>
                </div>
                @if (auth()->user()->isAdmin())
                    <div>
                        <label class="label" for="approach">Enfoque de IA <span class="font-normal text-ink-400">(solo administradores)</span></label>
                        <select id="approach" class="select">
                            @foreach ($approaches as $key => $a)
                                <option value="{{ $key }}" @selected($key === $defaultApproach)>{{ $a['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            <div>
                <label class="label" for="question">Su pregunta</label>
                <textarea id="question" class="textarea text-base" rows="3" maxlength="{{ config('querybi.sql.max_question_length') }}" required
                          placeholder="Ej.: ¿Cuáles son los cinco productos con mayor cantidad de ventas?"></textarea>
                <div class="mt-2 flex flex-wrap gap-2" id="examples">
                    @foreach (['¿Cuántas ventas completadas hubo cada mes de 2025?', '¿Cuánto vendimos por ciudad?', '¿Cuáles son los 5 productos más vendidos?', '¿Qué clientes nunca han comprado?', 'Ventas acumuladas mes a mes en 2025'] as $ex)
                        <button type="button" class="rounded-full border border-ink-200 bg-white px-3 py-1 text-xs text-ink-600 hover:border-brand-400 hover:text-brand-700" data-example="{{ $ex }}">{{ $ex }}</button>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button id="askBtn" class="btn btn-primary" @disabled($sources->isEmpty())>
                    <span id="askSpin" class="spinner hidden"></span><span id="askLabel">Consultar</span>
                </button>
                <span class="text-xs text-ink-500">La IA genera el SQL, el validador lo revisa y se ejecuta en solo lectura.</span>
            </div>
            <div id="askLoading" class="pulse-bar hidden rounded"></div>
        </form>

        <div id="askError" class="hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"></div>
        <div id="result"></div>
    </div>

    <aside class="space-y-4">
        <div class="card card-pad">
            <div class="mb-2 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-ink-900">Esquema disponible</h2>
                <span class="text-xs text-ink-400" id="schemaCount"></span>
            </div>
            <p class="mb-3 text-xs text-ink-500">Tablas y campos que la IA puede usar. Los campos sensibles están ocultos.</p>
            <div id="schemaBox" class="max-h-[28rem] space-y-1 overflow-y-auto text-sm"></div>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/result-view.js') }}"></script>
<script src="{{ asset('js/ask.js') }}"></script>
@endpush
