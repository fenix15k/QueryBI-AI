@extends('layouts.app')
@section('title', $experiment->name)
@section('heading', 'Experimento')
@section('actions')
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('experiments.index') }}" class="btn btn-ghost btn-sm">← Experimentos</a>
        <a href="{{ route('experiments.export.csv', $experiment) }}" class="btn btn-ghost btn-sm">CSV de ejecuciones</a>
        <a href="{{ route('experiments.export.json', $experiment) }}" class="btn btn-ghost btn-sm">Paquete de reproducibilidad (JSON)</a>
        <a href="{{ route('experiments.edit', $experiment) }}" class="btn btn-ghost btn-sm">Editar</a>
        <form method="POST" action="{{ route('experiments.destroy', $experiment) }}" onsubmit="return confirm('¿Eliminar el experimento con sus casos y ejecuciones?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Eliminar</button></form>
    </div>
@endsection

@php
    $pct = fn ($v) => number_format($v * 100, 1).' %';
    $label = fn ($a) => $approachLabels[$a] ?? $a;
    $summary = collect($metrics['summary']);
    $hasRuns = $summary->sum('n') > 0;
    $best = $hasRuns ? $summary->sortByDesc('accuracy')->first() : null;
@endphp

@section('content')
<div class="space-y-6">

    {{-- 1. Diseño --}}
    <div class="card card-pad">
        <h2 class="text-lg font-semibold text-ink-900">{{ $experiment->name }}</h2>
        <dl class="mt-4 grid gap-5 text-sm lg:grid-cols-2">
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-ink-500">Pregunta de investigación</dt><dd class="mt-1 text-ink-800">{{ $experiment->research_question }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-ink-500">Hipótesis</dt><dd class="mt-1 text-ink-800">{{ $experiment->hypothesis ?: '—' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-ink-500">Diseño</dt>
                <dd class="mt-1 text-ink-800">Variable independiente: enfoque de prompt ({{ collect($experiment->approaches)->map($label)->implode(' · ') }}).
                    Variable dependiente: <i>execution accuracy</i>. Controladas: fuente <b>{{ $experiment->dataSource?->name }}</b>, temperatura <b>{{ $experiment->temperature }}</b>, mismos {{ $experiment->cases->count() }} casos y SQL de referencia.
                    Línea base: <b>{{ $label($experiment->approaches[0]) }}</b>.</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-ink-500">Notas</dt><dd class="mt-1 text-ink-800">{{ $experiment->notes ?: '—' }}</dd></div>
        </dl>
        <div class="mt-4 rounded-lg bg-ink-50 px-4 py-3 text-xs text-ink-600">
            <b>Métricas:</b> % de SQL válido (pasa el validador) · % ejecutable · <b>precisión de ejecución</b> (resultado idéntico al SQL de referencia, ignorando alias y orden) con intervalo de Wilson 95 % · latencia · tokens · costo estimado ·
            comparación pareada contra la línea base con la prueba de McNemar.
        </div>
    </div>

    {{-- 2. Ejecución --}}
    <div class="card card-pad" x-data="{ running: false }">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="text-sm font-semibold text-ink-900">Ejecutar</h2>
            <span class="text-xs text-ink-500">{{ $runsCount }} ejecuciones guardadas · {{ $metrics['completed_cases'] }}/{{ $metrics['total_cases'] }} casos completos en todos los enfoques</span>
            <div class="ml-auto flex flex-wrap items-center gap-3">
                <label class="flex items-center gap-2 text-sm text-ink-600"><input type="checkbox" id="onlyPending" class="rounded border-ink-300" checked> Solo pendientes</label>
                <button id="btnRun" class="btn btn-primary btn-sm" @disabled($experiment->cases->isEmpty())>▶ Ejecutar experimento</button>
                <button id="btnStop" class="btn btn-ghost btn-sm hidden">Detener</button>
                @if ($runsCount)
                    <form method="POST" action="{{ route('experiments.runs.clear', $experiment) }}" onsubmit="return confirm('¿Borrar todas las ejecuciones guardadas?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Borrar ejecuciones</button></form>
                @endif
            </div>
        </div>
        <div id="runPanel" class="mt-4 hidden">
            <div class="h-2 overflow-hidden rounded-full bg-ink-100"><div id="runBar" class="h-full w-0 bg-brand-500 transition-all"></div></div>
            <div class="mt-2 flex justify-between text-xs text-ink-500"><span id="runText"></span><span id="runEta"></span></div>
            <div id="runLog" class="mt-3 max-h-48 overflow-y-auto rounded-lg bg-ink-950 p-3 font-mono text-xs leading-relaxed text-ink-300"></div>
        </div>
        <p class="mt-3 text-xs text-ink-500">Cada caso se ejecuta con cada enfoque llamando a la IA ({{ strtoupper(config('querybi.ai.driver')) }}). {{ $experiment->cases->count() * count($experiment->approaches) }} llamadas en total; puede tardar varios minutos y consume créditos de su proveedor.</p>
    </div>

    {{-- 3. Resultados --}}
    @if ($hasRuns)
        <div class="card overflow-hidden">
            <div class="border-b border-ink-100 px-5 py-4"><h2 class="text-sm font-semibold text-ink-900">Resultados por enfoque</h2></div>
            <div class="scroll-x">
                <table class="tbl">
                    <thead><tr><th>Enfoque</th><th class="num">Casos</th><th class="num">SQL válido</th><th class="num">Ejecutable</th><th class="num">Precisión</th><th class="num">IC 95 %</th><th class="num">Latencia IA</th><th class="num">Tokens</th><th class="num">Costo total</th></tr></thead>
                    <tbody>
                    @foreach ($summary as $s)
                        <tr @class(['bg-brand-50/60' => $best && $best['approach'] === $s['approach']])>
                            <td class="font-medium text-ink-900">{{ $label($s['approach']) }} @if ($loop->first)<span class="badge badge-mute ml-1">base</span>@endif</td>
                            <td class="num">{{ $s['n'] }}</td>
                            <td class="num">{{ $pct($s['valid_rate']) }}</td>
                            <td class="num">{{ $pct($s['exec_rate']) }}</td>
                            <td class="num font-semibold text-ink-900">{{ $pct($s['accuracy']) }} <span class="text-xs font-normal text-ink-400">({{ $s['correct'] }}/{{ $s['n'] }})</span></td>
                            <td class="num text-ink-500">{{ number_format($s['ci_low'] * 100, 0) }}–{{ number_format($s['ci_high'] * 100, 0) }} %</td>
                            <td class="num">{{ number_format($s['avg_ai_ms']) }} ms</td>
                            <td class="num">{{ number_format($s['avg_tokens']) }}</td>
                            <td class="num">US$ {{ number_format($s['total_cost'], 3) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="card card-pad"><h3 class="mb-3 text-sm font-semibold text-ink-900">Embudo: válido → ejecutable → correcto</h3><div class="h-64"><canvas id="chFunnel"></canvas></div></div>
            <div class="card card-pad"><h3 class="mb-3 text-sm font-semibold text-ink-900">Precisión por dificultad</h3><div class="h-64"><canvas id="chDiff"></canvas></div></div>
            <div class="card card-pad"><h3 class="mb-3 text-sm font-semibold text-ink-900">Tipos de resultado</h3><div class="h-64"><canvas id="chErr"></canvas></div></div>
        </div>

        @if (count($metrics['comparisons']))
            <div class="card overflow-hidden">
                <div class="border-b border-ink-100 px-5 py-4"><h2 class="text-sm font-semibold text-ink-900">Comparación pareada contra la línea base (prueba de McNemar)</h2></div>
                <div class="scroll-x">
                    <table class="tbl">
                        <thead><tr><th>Enfoque</th><th class="num">Casos pareados</th><th class="num">Solo base acierta</th><th class="num">Solo el enfoque acierta</th><th class="num">Δ precisión</th><th class="num">χ²</th><th class="num">p</th><th>Conclusión</th></tr></thead>
                        <tbody>
                        @foreach ($metrics['comparisons'] as $c)
                            <tr>
                                <td class="font-medium text-ink-900">{{ $label($c['other']) }}</td>
                                <td class="num">{{ $c['paired_cases'] }}</td>
                                <td class="num">{{ $c['only_base'] }}</td>
                                <td class="num">{{ $c['only_other'] }}</td>
                                <td class="num font-semibold {{ $c['delta_accuracy'] >= 0 ? 'text-brand-600' : 'text-red-600' }}">{{ $c['delta_accuracy'] >= 0 ? '+' : '' }}{{ number_format($c['delta_accuracy'] * 100, 1) }} pp</td>
                                <td class="num">{{ number_format($c['chi2'], 2) }}</td>
                                <td class="num">{{ $c['p_value'] < 0.001 ? '< 0,001' : number_format($c['p_value'], 3) }}</td>
                                <td>@if ($c['paired_cases'] < 10)<span class="badge badge-mute">pocos casos</span>@elseif ($c['significant'])<span class="badge badge-ok">diferencia significativa</span>@else<span class="badge badge-warn">no significativa</span>@endif</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-ink-100 px-5 py-3 text-xs text-ink-500">Significancia al 5 %. Con pocos casos el contraste tiene baja potencia: una diferencia «no significativa» no demuestra que no exista efecto. Δ en puntos porcentuales (pp).</p>
            </div>
        @endif
    @endif

    {{-- 4. Casos --}}
    <div class="card">
        <div class="flex flex-wrap items-center gap-3 border-b border-ink-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-ink-900">Casos de evaluación ({{ $experiment->cases->count() }})</h2>
            <span class="text-xs text-ink-500">✓ correcto · ✗ incorrecto · ○ sin ejecutar. Pulse una celda para ver el SQL.</span>
        </div>
        <div class="max-h-[34rem] overflow-auto">
            <table class="tbl">
                <thead><tr><th>#</th><th>Dif.</th><th>Pregunta</th>@foreach ($experiment->approaches as $a)<th class="text-center" title="{{ $label($a) }}">{{ \Illuminate\Support\Str::limit($label($a), 14) }}</th>@endforeach<th></th></tr></thead>
                <tbody>
                @foreach ($experiment->cases as $c)
                    <tr>
                        <td class="text-ink-400">{{ $loop->iteration }}</td>
                        <td><span class="badge {{ ['easy' => 'badge-ok', 'medium' => 'badge-warn', 'hard' => 'badge-bad'][$c->difficulty] ?? 'badge-mute' }}">{{ $difficulties[$c->difficulty] ?? $c->difficulty }}</span></td>
                        <td class="max-w-md">{{ $c->question }}</td>
                        @foreach ($experiment->approaches as $a)
                            @php $cell = $matrix[$c->id][$a] ?? null; @endphp
                            <td class="text-center">
                                <button type="button" class="rounded px-2 py-0.5 text-base hover:bg-ink-100 {{ $cell ? ($cell['correct'] ? 'text-brand-600' : 'text-red-600') : 'text-ink-300' }}" data-case="{{ $c->id }}" title="{{ $cell ? ($cell['correct'] ? 'Correcto' : $cell['error']) : 'Sin ejecutar' }}">{{ $cell ? ($cell['correct'] ? '✓' : '✗') : '○' }}</button>
                            </td>
                        @endforeach
                        <td class="whitespace-nowrap text-right">
                            <button type="button" class="text-xs font-semibold text-ink-500 hover:text-brand-600" data-edit="{{ json_encode(['id' => $c->id, 'question' => $c->question, 'expected_sql' => $c->expected_sql, 'difficulty' => $c->difficulty, 'category' => $c->category], JSON_UNESCAPED_UNICODE) }}">Editar</button>
                            <form method="POST" action="{{ route('cases.destroy', $c) }}" class="inline" onsubmit="return confirm('¿Eliminar el caso?')">@csrf @method('DELETE')<button class="ml-2 text-xs font-semibold text-red-600 hover:underline">Quitar</button></form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid gap-6 border-t border-ink-100 p-5 lg:grid-cols-2">
            <form method="POST" action="{{ route('experiments.cases.store', $experiment) }}" class="space-y-3">
                @csrf
                <h3 class="text-sm font-semibold text-ink-900">Agregar un caso</h3>
                <input class="input" name="question" placeholder="Pregunta en lenguaje natural" required>
                <textarea class="textarea font-mono !text-xs" name="expected_sql" rows="3" placeholder="SQL de referencia (la respuesta correcta)" required></textarea>
                <div class="flex gap-3">
                    <select class="select" name="difficulty">@foreach ($difficulties as $k => $l)<option value="{{ $k }}" @selected($k === 'medium')>{{ $l }}</option>@endforeach</select>
                    <input class="input" name="category" placeholder="Categoría (opcional)">
                </div>
                <button class="btn btn-dark btn-sm">Agregar caso</button>
            </form>
            <form method="POST" action="{{ route('experiments.cases.import', $experiment) }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <h3 class="text-sm font-semibold text-ink-900">Importar casos (CSV o JSON)</h3>
                <p class="text-xs text-ink-500">Columnas: <code class="font-mono">question, expected_sql, difficulty, category</code>. El SQL de referencia debe pasar el validador.</p>
                <input type="file" name="file" accept=".csv,.json,.txt" class="block w-full text-sm" required>
                <button class="btn btn-dark btn-sm">Importar</button>
            </form>
        </div>
    </div>
</div>

{{-- Modal: detalle de caso --}}
<dialog id="caseDialog" class="w-full max-w-4xl rounded-xl p-0 backdrop:bg-ink-950/60">
    <div class="flex items-center justify-between border-b border-ink-100 px-5 py-3"><h3 class="text-sm font-semibold text-ink-900">Detalle del caso</h3><button type="button" class="text-ink-500 hover:text-ink-900" onclick="document.getElementById('caseDialog').close()">✕</button></div>
    <div id="caseBody" class="max-h-[75vh] space-y-4 overflow-y-auto p-5 text-sm"></div>
</dialog>

{{-- Modal: editar caso --}}
<dialog id="editDialog" class="w-full max-w-2xl rounded-xl p-0 backdrop:bg-ink-950/60">
    <form id="editForm" method="POST" class="space-y-3 p-5">
        @csrf @method('PUT')
        <h3 class="text-sm font-semibold text-ink-900">Editar caso</h3>
        <p class="text-xs text-signal-600">Al guardar se descartan las ejecuciones previas de este caso.</p>
        <input class="input" name="question" id="ed_q" required>
        <textarea class="textarea font-mono !text-xs" rows="5" name="expected_sql" id="ed_sql" required></textarea>
        <div class="flex gap-3"><select class="select" name="difficulty" id="ed_diff">@foreach ($difficulties as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select><input class="input" name="category" id="ed_cat" placeholder="Categoría"></div>
        <div class="flex gap-2"><button class="btn btn-primary btn-sm">Guardar</button><button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('editDialog').close()">Cancelar</button></div>
    </form>
</dialog>
@endsection

@push('scripts')
<script src="{{ asset('js/result-view.js') }}"></script>
<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const approaches = @json($experiment->approaches);
    const labels = @json($approachLabels);
    const cases = @json($experiment->cases->map->only(['id', 'question']));
    const matrix = @json((object) $matrix);
    const urls = { run: @json(route('experiments.run-case', $experiment)), caseRuns: (id) => @json(url('admin/experiments/'.$experiment->id.'/cases')) + '/' + id + '/runs' };
    const $ = (id) => document.getElementById(id);

    // ── Ejecución con progreso ──
    let stop = false;
    $('btnStop').addEventListener('click', () => { stop = true; $('btnStop').textContent = 'Deteniendo…'; });
    $('btnRun').addEventListener('click', async () => {
        const onlyPending = $('onlyPending').checked;
        const queue = [];
        for (const a of approaches) for (const c of cases) if (!(onlyPending && matrix[c.id] && matrix[c.id][a])) queue.push({ c, a });
        if (!queue.length) { alert('No hay casos pendientes.'); return; }
        if (!confirm(`Se harán ${queue.length} llamadas a la IA. ¿Continuar?`)) return;

        stop = false;
        $('btnRun').disabled = true; $('btnStop').classList.remove('hidden'); $('btnStop').textContent = 'Detener'; $('runPanel').classList.remove('hidden'); $('runLog').innerHTML = '';
        let done = 0, aiErrors = 0, ok = 0; const t0 = Date.now();
        const log = (html) => { const l = $('runLog'); l.insertAdjacentHTML('beforeend', `<div>${html}</div>`); l.scrollTop = l.scrollHeight; };
        const tick = () => {
            $('runBar').style.width = `${(done / queue.length) * 100}%`;
            $('runText').textContent = `${done} de ${queue.length} · ${ok} correctos`;
            const el = (Date.now() - t0) / 1000; const eta = done ? Math.round((el / done) * (queue.length - done)) : 0;
            $('runEta').textContent = done ? `≈ ${Math.floor(eta / 60)} min ${eta % 60} s restantes` : '';
        };
        tick();

        async function worker() {
            while (queue.length && !stop && aiErrors < 4) {
                const { c, a } = queue.shift();
                try {
                    const res = await fetch(urls.run, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ case_id: c.id, approach: a }) });
                    const r = await res.json();
                    if (!res.ok) throw new Error(r.message || `HTTP ${res.status}`);
                    if (r.error_type === 'ai_error') { aiErrors++; log(`<span class="text-red-400">✗ IA · ${QB.esc(r.error_message)}</span>`); }
                    else { aiErrors = 0; if (r.is_correct) ok++; log(`${r.is_correct ? '<span class="text-brand-300">✓</span>' : '<span class="text-signal-400">✗</span>'} #${c.id} · ${QB.esc(labels[a] || a)} · ${r.error_type === 'none' ? 'correcto' : QB.esc(r.error_type)}`); }
                } catch (e) { aiErrors++; log(`<span class="text-red-400">✗ #${c.id} ${QB.esc(e.message)}</span>`); }
                done++; tick();
            }
        }
        await Promise.all([worker(), worker()]);
        if (aiErrors >= 4) log('<span class="text-red-400">Se detuvo: demasiados errores seguidos del proveedor de IA. Revise la API key y el modelo en el archivo .env.</span>');
        log(stop ? 'Detenido por el usuario.' : 'Finalizado. Actualizando resultados…');
        setTimeout(() => location.reload(), 1200);
    });

    // ── Detalle de caso ──
    document.querySelectorAll('[data-case]').forEach((b) => b.addEventListener('click', async () => {
        const body = $('caseBody'); body.innerHTML = '<p class="text-ink-500">Cargando…</p>'; $('caseDialog').showModal();
        const res = await fetch(urls.caseRuns(b.dataset.case), { headers: { Accept: 'application/json' } });
        const d = await res.json();
        let html = `<div><div class="label">Pregunta</div><p class="text-base font-medium">${QB.esc(d.case.question)}</p></div>
                    <div><div class="label">SQL de referencia</div><pre class="sql-block">${QB.highlight(d.case.expected_sql)}</pre></div>`;
        for (const a of approaches) {
            const r = d.runs.find((x) => x.approach === a);
            html += `<div class="rounded-lg border border-ink-100 p-4"><div class="mb-2 flex flex-wrap items-center gap-2"><b>${QB.esc(labels[a] || a)}</b>
                ${!r ? '<span class="badge badge-mute">sin ejecutar</span>' : r.is_correct ? '<span class="badge badge-ok">correcto</span>' : `<span class="badge badge-bad">${QB.esc(r.error_type)}</span>`}
                ${r && r.ai_ms ? `<span class="text-xs text-ink-500">${r.ai_ms} ms · ${(r.input_tokens || 0) + (r.output_tokens || 0)} tokens</span>` : ''}</div>`;
            if (r) {
                if (r.generated_sql) html += `<pre class="sql-block">${QB.highlight(r.generated_sql)}</pre>`;
                if (r.error_message) html += `<p class="mt-2 text-xs text-red-700">${QB.esc(r.error_message)}</p>`;
                html += `<details class="mt-2"><summary class="cursor-pointer text-xs font-semibold text-ink-500">Prompt y respuesta cruda</summary>
                    <pre class="sql-block mt-2 !text-[11px]">${QB.esc(r.user_prompt || '')}</pre><pre class="sql-block mt-2 !text-[11px]">${QB.esc(r.raw_response || '')}</pre></details>`;
            }
            html += '</div>';
        }
        body.innerHTML = html;
    }));

    // ── Editar caso ──
    document.querySelectorAll('[data-edit]').forEach((b) => b.addEventListener('click', () => {
        const c = JSON.parse(b.dataset.edit);
        $('editForm').action = @json(url('admin/cases')) + '/' + c.id;
        $('ed_q').value = c.question; $('ed_sql').value = c.expected_sql; $('ed_diff').value = c.difficulty; $('ed_cat').value = c.category || '';
        $('editDialog').showModal();
    }));

    // ── Gráficos ──
    const summary = @json($summary->values());
    if (summary.some((s) => s.n > 0) && $('chFunnel')) {
        const names = summary.map((s) => (labels[s.approach] || s.approach).replace(/ \(.*\)/, ''));
        const pc = (v) => Math.round(v * 1000) / 10;
        new Chart($('chFunnel'), { type: 'bar', data: { labels: names, datasets: [
            { label: 'SQL válido', data: summary.map((s) => pc(s.valid_rate)), backgroundColor: '#cdd5de', borderRadius: 4 },
            { label: 'Ejecutable', data: summary.map((s) => pc(s.exec_rate)), backgroundColor: '#55c0b5', borderRadius: 4 },
            { label: 'Correcto', data: summary.map((s) => pc(s.accuracy)), backgroundColor: '#0f8a7e', borderRadius: 4 },
        ] }, options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100, ticks: { callback: (v) => v + '%' } }, x: { grid: { display: false } } }, plugins: { legend: { position: 'bottom' } } } });

        const diffKeys = ['easy', 'medium', 'hard'], diffNames = { easy: 'Fácil', medium: 'Media', hard: 'Difícil' };
        const pal = ['#7d8c9f', '#f59e0b', '#2ba598', '#0a5851'];
        new Chart($('chDiff'), { type: 'bar', data: { labels: diffKeys.map((k) => diffNames[k]), datasets: summary.map((s, i) => ({ label: (labels[s.approach] || s.approach).replace(/ \(.*\)/, ''), data: diffKeys.map((k) => pc(s.by_difficulty?.[k]?.accuracy || 0)), backgroundColor: pal[i % pal.length], borderRadius: 4 })) },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100, ticks: { callback: (v) => v + '%' } }, x: { grid: { display: false } } }, plugins: { legend: { position: 'bottom' } } } });

        const errKeys = ['none', 'wrong_result', 'execution', 'validation', 'no_sql', 'ai_error'];
        const errNames = { none: 'Correcto', wrong_result: 'Resultado distinto', execution: 'Error de ejecución', validation: 'Rechazado', no_sql: 'Sin SQL', ai_error: 'Error de IA' };
        const errCol = { none: '#0f8a7e', wrong_result: '#f59e0b', execution: '#dc2626', validation: '#7c3aed', no_sql: '#7d8c9f', ai_error: '#445367' };
        new Chart($('chErr'), { type: 'bar', data: { labels: names, datasets: errKeys.map((k) => ({ label: errNames[k], data: summary.map((s) => s.errors[k] || 0), backgroundColor: errCol[k] })) },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, scales: { x: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }, y: { stacked: true, grid: { display: false } } }, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10 } } } } });
    }
})();
</script>
@endpush
