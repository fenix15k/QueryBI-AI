@extends('layouts.app')
@section('title', 'Consulta #'.$query->id)
@section('heading', 'Consulta #'.$query->id)
@section('actions')
    <div class="flex gap-2"><a href="{{ route('queries.index') }}" class="btn btn-ghost btn-sm">← Historial</a>
    <button onclick="window.print()" class="btn btn-ghost btn-sm">Imprimir / PDF</button>
    <form method="POST" action="{{ route('queries.destroy', $query) }}" onsubmit="return confirm('¿Eliminar esta consulta del historial? No se puede deshacer.')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Eliminar</button></form></div>
@endsection

@section('content')
<div class="space-y-6">
    <div class="card card-pad">
        <div class="text-xs font-semibold uppercase tracking-wide text-ink-500">Pregunta</div>
        <p class="mt-1 text-lg font-medium text-ink-900">{{ $query->question }}</p>
        <dl class="mt-4 grid gap-x-8 gap-y-2 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div><dt class="text-ink-500">Usuario</dt><dd class="font-medium">{{ $query->user?->name }}</dd></div>
            <div><dt class="text-ink-500">Fuente</dt><dd class="font-medium">{{ $query->dataSource?->name }}</dd></div>
            <div><dt class="text-ink-500">Fecha</dt><dd class="font-medium">{{ $query->created_at->format('d/m/Y H:i:s') }}</dd></div>
            <div><dt class="text-ink-500">Enfoque</dt><dd class="font-medium">{{ $query->approachLabel() }}</dd></div>
            @if ($query->model)<div><dt class="text-ink-500">Modelo</dt><dd class="font-mono text-xs">{{ $query->model }} · T={{ $query->temperature }}</dd></div>@endif
            @if ($query->schema_hash)<div><dt class="text-ink-500">Huella del esquema</dt><dd class="font-mono text-xs">{{ substr($query->schema_hash, 0, 12) }}</dd></div>@endif
            @if ($query->parent)<div><dt class="text-ink-500">Seguimiento de</dt><dd><a class="text-brand-600 hover:underline" href="{{ route('queries.show', $query->parent) }}">#{{ $query->parent->id }}</a></dd></div>@endif
            @if ($query->tables_used)<div><dt class="text-ink-500">Tablas usadas</dt><dd class="font-mono text-xs">{{ implode(', ', $query->tables_used) }}</dd></div>@endif
        </dl>
    </div>

    <div id="result"></div>

    @if ($showPrompt && $query->user_prompt)
        <details class="card card-pad">
            <summary class="cursor-pointer text-sm font-semibold text-ink-900">Datos de reproducibilidad (prompt enviado a la IA)</summary>
            <div class="mt-4 space-y-4">
                <div><div class="label">Prompt de sistema</div><pre class="sql-block !text-[12px]">{{ $query->system_prompt }}</pre></div>
                <div><div class="label">Prompt de usuario (incluye el contexto del esquema)</div><pre class="sql-block !text-[12px]">{{ $query->user_prompt }}</pre></div>
                <div><div class="label">Respuesta cruda del modelo</div><pre class="sql-block !text-[12px]">{{ $query->raw_response }}</pre></div>
            </div>
        </details>
    @endif
</div>
@endsection

@php
    $payload = [
        'id' => $query->id, 'status' => $query->status, 'status_label' => $query->statusLabel(), 'error' => $query->error_message,
        'explanation' => $query->explanation, 'chart' => $query->chart_hint, 'sql' => $query->final_sql ?: $query->generated_sql,
        'validation' => $query->validation, 'row_count' => $query->row_count, 'truncated' => $query->truncated,
        'timing' => ['ai_ms' => $query->ai_ms, 'exec_ms' => $query->exec_ms],
        'usage' => ['model' => $query->model, 'input_tokens' => $query->input_tokens, 'output_tokens' => $query->output_tokens, 'cost_usd' => $query->cost_usd],
        'columns' => $query->columns, 'rows' => $query->rows, 'feedback' => $query->feedback,
    ];
@endphp
@push('scripts')
<script src="{{ asset('js/result-view.js') }}"></script>
<script>
    const data = @json($payload);
    QB.renderResult(document.getElementById('result'), data, {
        rerunUrl: `/ajax/queries/${data.id}/rerun`,
        csvUrl: `/historial/${data.id}/csv`,
        feedbackUrl: `/historial/${data.id}/valoracion`,
        followupUrl: `/consultar?followup=${data.id}`,
        onRerun: (d) => { window.location = `/historial/${d.id}`; },
    });
</script>
@endpush
