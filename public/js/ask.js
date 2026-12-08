/* QueryBI AI — pantalla "Consultar" */
(function () {
    const $ = (id) => document.getElementById(id);
    const form = $('askForm');
    if (!form) return;

    const headers = () => ({ 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': QB.csrf() });

    function ctxFor(d) {
        return {
            rerunUrl: `/ajax/queries/${d.id}/rerun`,
            csvUrl: `/historial/${d.id}/csv`,
            feedbackUrl: `/historial/${d.id}/valoracion`,
            detailUrl: `/historial/${d.id}`,
            followupUrl: `/consultar?followup=${d.id}`,
        };
    }

    function setLoading(on) {
        $('askBtn').disabled = on;
        $('askSpin').classList.toggle('hidden', !on);
        $('askLabel').textContent = on ? 'Consultando…' : 'Consultar';
        $('askLoading').classList.toggle('hidden', !on);
    }

    function showError(msg) {
        const box = $('askError');
        box.textContent = msg;
        box.classList.remove('hidden');
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        $('askError').classList.add('hidden');
        const question = $('question').value.trim();
        if (question.length < 3) return showError('Escriba una pregunta de al menos 3 caracteres.');

        const payload = { data_source_id: Number($('source').value), question };
        if ($('approach')) payload.approach = $('approach').value;
        if ($('parentId')) payload.parent_id = Number($('parentId').value);

        setLoading(true);
        try {
            const res = await fetch('/ajax/queries', { method: 'POST', headers: headers(), body: JSON.stringify(payload) });
            let data = {};
            try { data = await res.json(); } catch (_) { /* respuesta no JSON */ }
            if (res.status === 429) throw new Error('Demasiadas consultas seguidas. Espere un minuto e intente de nuevo.');
            if (res.status === 422) throw new Error(Object.values(data.errors || {}).flat().join(' ') || data.message || 'Datos no válidos.');
            if (res.status === 403) throw new Error(data.message || 'No tiene acceso a esta fuente de datos.');
            if (res.status === 401 || res.status === 419) throw new Error('La sesión expiró. Recargue la página e inicie sesión.');
            if (!data.id) throw new Error(data.message || 'No se pudo procesar la consulta.');
            // 502 = fallo del proveedor de IA: igualmente viene un registro con el mensaje
            QB.renderResult($('result'), data, ctxFor(data));
            $('result').scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (err) {
            showError(err.message);
        } finally {
            setLoading(false);
        }
    });

    document.querySelectorAll('[data-example]').forEach((b) => b.addEventListener('click', () => {
        $('question').value = b.dataset.example;
        $('question').focus();
    }));

    $('question').addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) form.requestSubmit();
    });

    // Esquema de la fuente seleccionada
    async function loadSchema() {
        const id = $('source').value;
        const box = $('schemaBox');
        box.innerHTML = '';
        $('schemaCount').textContent = '';
        if (!id) return;
        try {
            const res = await fetch(`/ajax/sources/${id}/schema`, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error();
            const schema = await res.json();
            $('schemaCount').textContent = `${schema.tables.length} tablas`;
            box.innerHTML = schema.tables.map((t) => `
                <details class="rounded-lg border border-ink-100 px-3 py-2">
                    <summary class="cursor-pointer font-medium text-ink-800">${QB.esc(t.name)}</summary>
                    ${t.description ? `<p class="mt-1 text-xs text-ink-500">${QB.esc(t.description)}</p>` : ''}
                    <ul class="mt-2 space-y-0.5 font-mono text-xs text-ink-600">${t.columns.map((c) => `<li>${c.primary ? '🔑 ' : ''}${QB.esc(c.name)} <span class="text-ink-400">${QB.esc(c.type)}</span></li>`).join('')}</ul>
                </details>`).join('');
        } catch (_) {
            box.innerHTML = '<p class="text-xs text-ink-500">No se pudo cargar el esquema.</p>';
        }
    }
    $('source').addEventListener('change', loadSchema);
    loadSchema();
})();
