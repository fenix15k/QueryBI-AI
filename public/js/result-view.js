/* QueryBI AI — renderizado de resultados (compartido por "Consultar" y "Historial/detalle") */
window.QB = (function () {
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const nf = new Intl.NumberFormat('es-PE', { maximumFractionDigits: 2 });
    const isNum = (v) => v !== null && v !== '' && (typeof v === 'number' || /^-?\d+(\.\d+)?$/.test(String(v)));
    const PALETTE = ['#0f8a7e', '#f59e0b', '#445367', '#2ba598', '#d97706', '#7d8c9f', '#0a5851', '#fbbf24', '#2f3c4e', '#8fd9d0'];

    const KEYWORDS = new Set(('SELECT FROM WHERE GROUP BY HAVING ORDER LIMIT OFFSET JOIN INNER LEFT RIGHT FULL OUTER CROSS ON USING AS AND OR NOT IN IS NULL LIKE BETWEEN EXISTS ' +
        'DISTINCT ASC DESC CASE WHEN THEN ELSE END UNION ALL WITH OVER PARTITION INTERVAL TRUE FALSE').split(' '));

    function highlight(sql) {
        const re = /('(?:[^'\\]|\\.|'')*')|(\b\d+(?:\.\d+)?\b)|(\b[A-Za-z_][A-Za-z0-9_]*\b)|([\s\S])/g;
        let out = '', m;
        while ((m = re.exec(sql)) !== null) {
            if (m[1]) out += `<span class="sql-str">${esc(m[1])}</span>`;
            else if (m[2]) out += `<span class="sql-num">${esc(m[2])}</span>`;
            else if (m[3]) {
                if (KEYWORDS.has(m[3].toUpperCase())) out += `<span class="sql-kw">${esc(m[3])}</span>`;
                else if (/^\s*\(/.test(sql.slice(re.lastIndex, re.lastIndex + 8))) out += `<span class="sql-fn">${esc(m[3])}</span>`;
                else out += esc(m[3]);
            } else out += esc(m[0]);
        }
        return out;
    }

    function statusBadge(status, label) {
        const cls = { success: 'badge-ok', rejected: 'badge-warn', no_sql: 'badge-warn', exec_error: 'badge-bad', ai_error: 'badge-bad' }[status] || 'badge-mute';
        return `<span class="badge ${cls}">${esc(label)}</span>`;
    }

    function checklist(validation) {
        if (!validation || !validation.checks) return '';
        const items = validation.checks.map((c) => `<li class="step ${c.passed ? 'is-ok' : 'is-bad'}"><span class="step-dot"></span>${esc(c.label)}</li>`).join('');
        const errs = (validation.errors || []).map((e) => `<li>${esc(e)}</li>`).join('');
        const warns = (validation.warnings || []).map((e) => `<li>${esc(e)}</li>`).join('');
        return `<div class="grid gap-x-6 gap-y-1.5 sm:grid-cols-2"><ul class="space-y-1.5">${items}</ul>
            <div class="text-sm">${errs ? `<ul class="list-inside list-disc text-red-700">${errs}</ul>` : ''}${warns ? `<ul class="mt-2 list-inside list-disc text-signal-600">${warns}</ul>` : ''}</div></div>`;
    }

    function guessAxes(columns, rows) {
        const numeric = columns.map((_, i) => rows.length > 0 && rows.every((r) => r[i] === null || isNum(r[i])));
        let label = numeric.findIndex((n) => !n);
        if (label === -1) label = 0;
        let value = numeric.findIndex((n, i) => n && i !== label);
        if (value === -1) value = columns.length > 1 ? (label === 0 ? 1 : 0) : 0;
        return { label, value, numeric };
    }

    function tableHtml(columns, rows, numeric) {
        const shown = rows.slice(0, 200);
        const head = columns.map((c, i) => `<th class="${numeric[i] ? 'num' : ''}">${esc(c)}</th>`).join('');
        const body = shown.map((r) => `<tr>${r.map((v, i) => `<td class="${numeric[i] ? 'num' : ''}">${v === null ? '<span class="text-ink-300">∅</span>' : numeric[i] ? esc(nf.format(Number(v))) : esc(v)}</td>`).join('')}</tr>`).join('');
        const note = rows.length > shown.length ? `<p class="px-3 py-2 text-xs text-ink-500">Mostrando ${shown.length} de ${rows.length} filas. Descargue el CSV para ver todas.</p>` : '';
        return `<div class="max-h-table rounded-lg border border-ink-100"><table class="tbl"><thead><tr>${head}</tr></thead><tbody>${body}</tbody></table></div>${note}`;
    }

    function kpiHtml(columns, row) {
        return `<div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">${columns.map((c, i) => `
            <div class="rounded-xl border border-ink-100 bg-ink-50 p-5"><div class="text-xs font-semibold uppercase tracking-wide text-ink-500">${esc(c.replace(/_/g, ' '))}</div>
            <div class="mt-1 text-3xl font-semibold tabular-nums text-ink-900">${isNum(row[i]) ? esc(nf.format(Number(row[i]))) : esc(row[i])}</div></div>`).join('')}</div>`;
    }

    /**
     * @param {HTMLElement} el
     * @param {object} d  respuesta de la API
     * @param {object} ctx {csvUrl, rerunUrl, feedbackUrl, followupUrl, detailUrl, onRerun(newData)}
     */
    function renderResult(el, d, ctx = {}) {
        const cols = d.columns || [];
        const rows = d.rows || [];
        const ok = d.status === 'success';
        const axes = guessAxes(cols, rows);
        const kpiMode = ok && rows.length === 1 && cols.length <= 6;
        let view = d.chart && ['bar', 'line', 'pie'].includes(d.chart) && rows.length > 1 && cols.length > 1 ? d.chart : kpiMode ? 'kpi' : 'table';

        const sql = d.sql || d.generated_sql || '';
        const timing = [];
        if (d.timing?.ai_ms != null) timing.push(`IA ${nf.format(d.timing.ai_ms)} ms`);
        if (d.timing?.exec_ms != null) timing.push(`SQL ${nf.format(d.timing.exec_ms)} ms`);
        if (d.usage?.input_tokens) timing.push(`${nf.format(d.usage.input_tokens + (d.usage.output_tokens || 0))} tokens`);
        if (d.usage?.cost_usd) timing.push(`≈ US$ ${Number(d.usage.cost_usd).toFixed(4)}`);

        el.innerHTML = `
        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-ink-100 px-5 py-3">
                ${statusBadge(d.status, d.status_label)}
                <span class="text-xs text-ink-500">${esc(timing.join(' · '))}</span>
                <span class="ml-auto flex gap-2 no-print">
                    ${ctx.detailUrl ? `<a class="btn btn-ghost btn-sm" href="${esc(ctx.detailUrl)}">Ver detalle</a>` : ''}
                    ${ok && ctx.followupUrl ? `<a class="btn btn-ghost btn-sm" href="${esc(ctx.followupUrl)}">Preguntar sobre este resultado</a>` : ''}
                </span>
            </div>
            <div class="space-y-5 p-5">
                ${d.explanation ? `<p class="text-sm text-ink-700">${esc(d.explanation)}</p>` : ''}
                ${d.error && !ok ? `<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">${esc(d.error)}</div>` : ''}

                ${sql ? `<div>
                    <div class="mb-1.5 flex items-center justify-between"><span class="label !mb-0">SQL generado</span>
                        <span class="flex gap-2 no-print">
                            <button type="button" class="btn btn-ghost btn-sm" data-act="copy">Copiar</button>
                            ${ctx.rerunUrl ? '<button type="button" class="btn btn-ghost btn-sm" data-act="edit">Editar y ejecutar</button>' : ''}
                        </span></div>
                    <pre class="sql-block" data-sql>${highlight(sql)}</pre>
                    <div data-editor class="hidden">
                        <textarea class="textarea font-mono text-[13px]" rows="6" spellcheck="false">${esc(sql)}</textarea>
                        <div class="mt-2 flex items-center gap-2"><button type="button" class="btn btn-primary btn-sm" data-act="run">Validar y ejecutar</button>
                        <button type="button" class="btn btn-ghost btn-sm" data-act="cancel">Cancelar</button><span class="text-xs text-ink-500" data-edit-msg></span></div>
                    </div></div>` : ''}

                ${d.validation ? `<div><div class="label">Validación de seguridad</div>${checklist(d.validation)}</div>` : ''}

                ${ok ? `<div>
                    <div class="mb-3 flex flex-wrap items-center gap-2 no-print">
                        <span class="label !mb-0 mr-1">Resultado · ${nf.format(d.row_count)} fila${d.row_count === 1 ? '' : 's'}${d.truncated ? ' (truncado)' : ''}</span>
                        <div class="inline-flex overflow-hidden rounded-lg border border-ink-200" data-views>
                            ${[['table', 'Tabla'], ['bar', 'Barras'], ['line', 'Líneas'], ['pie', 'Circular']].map(([k, l]) => `<button type="button" data-view="${k}" class="px-3 py-1.5 text-xs font-semibold ${view === k ? 'bg-ink-800 text-white' : 'bg-white text-ink-600 hover:bg-ink-50'}">${l}</button>`).join('')}
                        </div>
                        <span class="hidden items-center gap-2 text-xs text-ink-600" data-axes>
                            Eje <select class="select !w-auto !py-1 !text-xs" data-axis="label">${cols.map((c, i) => `<option value="${i}" ${i === axes.label ? 'selected' : ''}>${esc(c)}</option>`).join('')}</select>
                            Valor <select class="select !w-auto !py-1 !text-xs" data-axis="value">${cols.map((c, i) => `<option value="${i}" ${i === axes.value ? 'selected' : ''}>${esc(c)}</option>`).join('')}</select>
                        </span>
                        ${ctx.csvUrl ? `<a class="btn btn-ghost btn-sm ml-auto" href="${esc(ctx.csvUrl)}">Descargar CSV</a>` : ''}
                    </div>
                    ${kpiMode ? `<div data-kpi class="mb-4">${kpiHtml(cols, rows[0])}</div>` : ''}
                    <div data-table>${rows.length ? tableHtml(cols, rows, axes.numeric) : '<p class="rounded-lg bg-ink-50 px-4 py-6 text-center text-sm text-ink-500">La consulta no devolvió filas.</p>'}</div>
                    <div data-chart class="hidden"><div class="h-80"><canvas></canvas></div></div>
                </div>` : ''}

                ${ctx.feedbackUrl && ok ? `<div class="flex flex-wrap items-center gap-3 border-t border-ink-100 pt-4 text-sm no-print" data-feedback>
                    <span class="text-ink-600">¿La respuesta es correcta?</span>
                    <button type="button" data-fb="correct" class="btn btn-ghost btn-sm ${d.feedback === 'correct' ? '!border-brand-500 !bg-brand-50 !text-brand-700' : ''}">👍 Sí</button>
                    <button type="button" data-fb="incorrect" class="btn btn-ghost btn-sm ${d.feedback === 'incorrect' ? '!border-red-400 !bg-red-50 !text-red-700' : ''}">👎 No</button>
                    <span class="text-xs text-ink-500" data-fb-msg></span></div>` : ''}
            </div>
        </div>`;

        // ── Interacciones ──
        const q = (s) => el.querySelector(s);
        let chart = null;

        function drawChart(type) {
            const canvas = q('[data-chart] canvas');
            if (chart) chart.destroy();
            const li = Number(q('[data-axis="label"]').value), vi = Number(q('[data-axis="value"]').value);
            const labels = rows.slice(0, 60).map((r) => String(r[li] ?? '∅'));
            const data = rows.slice(0, 60).map((r) => (isNum(r[vi]) ? Number(r[vi]) : 0));
            const isPie = type === 'pie';
            chart = new Chart(canvas, {
                type: isPie ? 'doughnut' : type,
                data: { labels, datasets: [{ label: cols[vi], data, backgroundColor: isPie ? labels.map((_, i) => PALETTE[i % PALETTE.length]) : '#0f8a7e', borderColor: type === 'line' ? '#0f8a7e' : undefined, borderRadius: type === 'bar' ? 4 : 0, tension: .3, pointRadius: type === 'line' ? 3 : 0, fill: false }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: isPie, position: 'right' } }, scales: isPie ? {} : { y: { beginAtZero: true }, x: { grid: { display: false } } } },
            });
        }

        function setView(v) {
            view = v;
            q('[data-table]')?.classList.toggle('hidden', v !== 'table' && v !== 'kpi');
            q('[data-chart]')?.classList.toggle('hidden', v === 'table' || v === 'kpi');
            const axes = q('[data-axes]');
            if (axes) { axes.classList.toggle('hidden', v === 'table' || v === 'kpi'); axes.classList.toggle('inline-flex', !(v === 'table' || v === 'kpi')); }
            el.querySelectorAll('[data-view]').forEach((b) => {
                const on = b.dataset.view === v;
                b.className = `px-3 py-1.5 text-xs font-semibold ${on ? 'bg-ink-800 text-white' : 'bg-white text-ink-600 hover:bg-ink-50'}`;
            });
            if (v !== 'table' && v !== 'kpi') drawChart(v);
        }
        if (ok) {
            el.querySelectorAll('[data-view]').forEach((b) => b.addEventListener('click', () => setView(b.dataset.view)));
            el.querySelectorAll('[data-axis]').forEach((s) => s.addEventListener('change', () => view !== 'table' && view !== 'kpi' && drawChart(view)));
            setView(view === 'kpi' ? 'table' : view);
        }

        q('[data-act="copy"]')?.addEventListener('click', async (e) => {
            try { await navigator.clipboard.writeText(sql); e.target.textContent = '¡Copiado!'; setTimeout(() => (e.target.textContent = 'Copiar'), 1500); } catch (_) { /* sin permiso */ }
        });
        const editor = q('[data-editor]');
        q('[data-act="edit"]')?.addEventListener('click', () => { editor.classList.remove('hidden'); q('[data-sql]').classList.add('hidden'); });
        q('[data-act="cancel"]')?.addEventListener('click', () => { editor.classList.add('hidden'); q('[data-sql]').classList.remove('hidden'); });
        q('[data-act="run"]')?.addEventListener('click', async (e) => {
            const btn = e.target, msg = q('[data-edit-msg]');
            btn.disabled = true; msg.textContent = 'Ejecutando…';
            try {
                const res = await fetch(ctx.rerunUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify({ sql: editor.querySelector('textarea').value }) });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Error al ejecutar.');
                ctx.onRerun ? ctx.onRerun(data) : renderResult(el, data, { ...ctx, rerunUrl: `/ajax/queries/${data.id}/rerun`, csvUrl: `/historial/${data.id}/csv`, feedbackUrl: `/historial/${data.id}/valoracion`, detailUrl: `/historial/${data.id}`, followupUrl: `/consultar?followup=${data.id}` });
            } catch (err) { msg.textContent = err.message; btn.disabled = false; }
        });

        el.querySelectorAll('[data-fb]').forEach((b) => b.addEventListener('click', async () => {
            const msg = q('[data-fb-msg]');
            try {
                const res = await fetch(ctx.feedbackUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify({ feedback: b.dataset.fb }) });
                if (!res.ok) throw new Error();
                msg.textContent = 'Gracias, valoración guardada.';
                el.querySelectorAll('[data-fb]').forEach((x) => x.classList.remove('!border-brand-500', '!bg-brand-50', '!text-brand-700', '!border-red-400', '!bg-red-50', '!text-red-700'));
                b.classList.add(...(b.dataset.fb === 'correct' ? ['!border-brand-500', '!bg-brand-50', '!text-brand-700'] : ['!border-red-400', '!bg-red-50', '!text-red-700']));
            } catch (_) { msg.textContent = 'No se pudo guardar la valoración.'; }
        }));
    }

    return { renderResult, highlight, esc, csrf };
})();
