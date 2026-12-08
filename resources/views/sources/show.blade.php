@extends('layouts.app')
@section('title', $source->name)
@section('heading', $source->name)
@section('actions')
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('sources.index') }}" class="btn btn-ghost btn-sm">← Fuentes</a>
        <a href="{{ route('sources.edit', $source) }}" class="btn btn-ghost btn-sm">Editar conexión</a>
        <form method="POST" action="{{ route('sources.destroy', $source) }}" onsubmit="return confirm('¿Eliminar la fuente, su esquema, historial y experimentos?')">@csrf @method('DELETE')
            <button class="btn btn-danger btn-sm">Eliminar</button></form>
    </div>
@endsection

@section('content')
<div class="space-y-6">
    {{-- Conexión --}}
    <div class="card card-pad flex flex-wrap items-center gap-4">
        <div class="min-w-0 flex-1">
            <div class="font-mono text-sm text-ink-700">{{ $source->username }}&#64;{{ $source->host }}:{{ $source->port }}/{{ $source->database }}</div>
            <div class="mt-1 text-xs text-ink-500">{{ $source->description }}</div>
            <div class="mt-1 text-xs text-ink-400">Último sincronizado: {{ $source->last_synced_at?->diffForHumans() ?? 'nunca' }}</div>
        </div>
        <span id="connMsg" class="text-sm"></span>
        <button type="button" id="btnTest" class="btn btn-ghost btn-sm">Probar conexión</button>
        <form method="POST" action="{{ route('sources.sync', $source) }}">@csrf<button class="btn btn-primary btn-sm">Sincronizar esquema</button></form>
    </div>

    {{-- Editor de esquema --}}
    <div class="card">
        <div class="border-b border-ink-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-ink-900">Esquema: tablas y campos</h2>
            <p class="mt-1 text-xs text-ink-500">Lo que se deshabilita no lo ve la IA y el validador lo rechaza. Las descripciones se envían a la IA como contexto (mejoran la precisión). Los cambios se guardan automáticamente.</p>
        </div>
        @forelse ($source->tables as $t)
            <details class="border-b border-ink-100 last:border-0" @if($loop->first) open @endif>
                <summary class="flex cursor-pointer items-center gap-3 px-5 py-3 hover:bg-ink-50">
                    <label class="flex items-center" onclick="event.stopPropagation()">
                        <input type="checkbox" class="rounded border-ink-300" data-url="{{ route('schema.tables.update', $t) }}" data-field="is_enabled" @checked($t->is_enabled)>
                    </label>
                    <span class="font-mono text-sm font-medium text-ink-900">{{ $t->name }}</span>
                    <span class="text-xs text-ink-400">{{ $t->columns->count() }} campos</span>
                    <span class="ml-auto text-[11px]" data-saved></span>
                </summary>
                <div class="space-y-3 px-5 pb-5">
                    <input class="input" placeholder="Descripción de la tabla para la IA…" value="{{ $t->description }}" data-url="{{ route('schema.tables.update', $t) }}" data-field="description">
                    <div class="scroll-x rounded-lg border border-ink-100">
                        <table class="tbl">
                            <thead><tr><th class="w-12">Usar</th><th>Campo</th><th>Tipo</th><th>Descripción para la IA</th></tr></thead>
                            <tbody>
                            @foreach ($t->columns as $c)
                                <tr>
                                    <td><input type="checkbox" class="rounded border-ink-300" data-url="{{ route('schema.columns.update', $c) }}" data-field="is_enabled" @checked($c->is_enabled)></td>
                                    <td class="font-mono text-xs">{{ $c->is_primary ? '🔑 ' : '' }}{{ $c->name }}</td>
                                    <td class="font-mono text-xs text-ink-500">{{ $c->data_type }}</td>
                                    <td><input class="input !py-1 !text-xs" value="{{ $c->description }}" placeholder="Opcional" data-url="{{ route('schema.columns.update', $c) }}" data-field="description"></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </details>
        @empty
            <p class="px-5 py-10 text-center text-sm text-ink-500">Aún no hay tablas. Pulse «Sincronizar esquema» para leerlas de la base de datos.</p>
        @endforelse
    </div>

    {{-- Relaciones --}}
    <div class="card card-pad">
        <h2 class="text-sm font-semibold text-ink-900">Relaciones entre tablas</h2>
        <p class="mt-1 text-xs text-ink-500">Se detectan de las claves foráneas. Agregue manualmente las que falten (por ejemplo ventas.id_cliente → clientes.id_cliente) para que la IA sepa cómo unir las tablas.</p>
        <ul class="mt-4 divide-y divide-ink-100 text-sm">
            @forelse ($relations as $r)
                <li class="flex items-center gap-3 py-2">
                    <span class="font-mono text-xs">{{ $r->from->schemaTable->name }}.{{ $r->from->name }} <span class="text-brand-500">→</span> {{ $r->to->schemaTable->name }}.{{ $r->to->name }}</span>
                    <span class="badge {{ $r->is_inferred ? 'badge-mute' : 'badge-info' }}">{{ $r->is_inferred ? 'detectada' : 'manual' }}</span>
                    <form method="POST" action="{{ route('relations.destroy', $r) }}" class="ml-auto">@csrf @method('DELETE')<button class="text-xs font-semibold text-red-600 hover:underline">Quitar</button></form>
                </li>
            @empty
                <li class="py-3 text-ink-500">Sin relaciones registradas.</li>
            @endforelse
        </ul>
        @if ($allColumns->isNotEmpty())
            <form method="POST" action="{{ route('sources.relations.store', $source) }}" class="mt-4 flex flex-wrap items-end gap-3">
                @csrf
                <div><label class="label">Campo origen</label><select class="select !w-64 font-mono !text-xs" name="from_column_id">@foreach ($allColumns as $c)<option value="{{ $c->id }}">{{ $c->schemaTable->name }}.{{ $c->name }}</option>@endforeach</select></div>
                <div><label class="label">Referencia a</label><select class="select !w-64 font-mono !text-xs" name="to_column_id">@foreach ($allColumns as $c)<option value="{{ $c->id }}">{{ $c->schemaTable->name }}.{{ $c->name }}</option>@endforeach</select></div>
                <button class="btn btn-dark btn-sm">Agregar relación</button>
            </form>
        @endif
    </div>

    {{-- Contexto y ejemplos --}}
    <form method="POST" action="{{ route('sources.context', $source) }}" class="card card-pad space-y-4"
          x-data="{ examples: @js(collect($source->few_shot_examples ?? [])->values()->all()) }">
        @csrf @method('PUT')
        <div>
            <h2 class="text-sm font-semibold text-ink-900">Contexto de negocio</h2>
            <p class="mt-1 text-xs text-ink-500">Reglas, glosario y aclaraciones que la IA debe respetar (por ejemplo: «una venta cuenta solo si estado = 'Completada'»).</p>
            <textarea class="textarea mt-2" name="context_notes" rows="5">{{ old('context_notes', $source->context_notes) }}</textarea>
        </div>
        <div>
            <h2 class="text-sm font-semibold text-ink-900">Ejemplos pregunta → SQL (few-shot)</h2>
            <p class="mt-1 text-xs text-ink-500">Se usan en el enfoque «Esquema completo + ejemplos». Máximo 10. No repita preguntas de su conjunto de evaluación.</p>
            <template x-for="(ex, i) in examples" :key="i">
                <div class="mt-3 grid gap-2 rounded-lg border border-ink-100 p-3 sm:grid-cols-2">
                    <input class="input" :name="`examples[${i}][question]`" x-model="ex.question" placeholder="Pregunta">
                    <textarea class="textarea font-mono !text-xs" rows="2" :name="`examples[${i}][sql]`" x-model="ex.sql" placeholder="SELECT …"></textarea>
                    <button type="button" class="text-left text-xs font-semibold text-red-600 hover:underline" @click="examples.splice(i, 1)">Quitar ejemplo</button>
                </div>
            </template>
            <button type="button" class="btn btn-ghost btn-sm mt-3" x-show="examples.length < 10" @click="examples.push({question: '', sql: ''})">+ Agregar ejemplo</button>
        </div>
        <button class="btn btn-primary btn-sm">Guardar contexto</button>
    </form>

    {{-- Acceso --}}
    <form method="POST" action="{{ route('sources.access', $source) }}" class="card card-pad">
        @csrf @method('PUT')
        <h2 class="text-sm font-semibold text-ink-900">Usuarios con acceso</h2>
        <p class="mt-1 text-xs text-ink-500">Los administradores siempre tienen acceso.</p>
        <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($users as $u)
                <label class="flex items-center gap-2 rounded-lg border border-ink-100 px-3 py-2 text-sm">
                    <input type="checkbox" name="users[]" value="{{ $u->id }}" class="rounded border-ink-300" @checked(in_array($u->id, $assigned)) @disabled($u->role === 'admin')>
                    <span class="min-w-0 truncate">{{ $u->name }} <span class="text-xs text-ink-400">{{ $u->email }}</span></span>
                </label>
            @endforeach
        </div>
        <button class="btn btn-dark btn-sm mt-4">Guardar accesos</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    async function patch(el) {
        const body = { [el.dataset.field]: el.type === 'checkbox' ? el.checked : el.value };
        const mark = el.closest('details')?.querySelector('[data-saved]');
        try {
            const res = await fetch(el.dataset.url, { method: 'PATCH', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) });
            if (!res.ok) throw new Error();
            if (mark) { mark.textContent = '✓ guardado'; mark.className = 'ml-auto text-[11px] text-brand-600'; setTimeout(() => (mark.textContent = ''), 1500); }
        } catch (_) { if (mark) { mark.textContent = 'error al guardar'; mark.className = 'ml-auto text-[11px] text-red-600'; } }
    }
    const timers = new WeakMap();
    document.querySelectorAll('[data-url][data-field]').forEach((el) => {
        if (el.type === 'checkbox') el.addEventListener('change', () => patch(el));
        else el.addEventListener('input', () => { clearTimeout(timers.get(el)); timers.set(el, setTimeout(() => patch(el), 600)); });
    });

    document.getElementById('btnTest').addEventListener('click', async (e) => {
        const msg = document.getElementById('connMsg'); e.target.disabled = true; msg.textContent = 'Probando…'; msg.className = 'text-sm text-ink-500';
        try {
            const res = await fetch(@json(route('sources.test', $source)), { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
            const d = await res.json();
            msg.textContent = d.message; msg.className = 'text-sm ' + (d.ok ? 'text-brand-600' : 'text-red-600');
        } catch (_) { msg.textContent = 'No se pudo probar.'; msg.className = 'text-sm text-red-600'; }
        e.target.disabled = false;
    });
</script>
@endpush
