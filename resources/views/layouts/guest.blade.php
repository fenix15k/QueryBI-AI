<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · QueryBI AI</title>
    <link href="https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['"Schibsted Grotesk"', 'ui-sans-serif', 'system-ui'], mono: ['"JetBrains Mono"', 'ui-monospace'] },
            colors: {
                ink: { 50:'#f3f5f7', 100:'#e5e9ee', 200:'#cdd5de', 300:'#a9b5c3', 400:'#7d8c9f', 500:'#5b6b80', 600:'#445367', 700:'#2f3c4e', 800:'#1d2836', 900:'#111924', 950:'#0b121b' },
                brand: { 50:'#e8f7f5', 100:'#c6ece7', 200:'#8fd9d0', 300:'#55c0b5', 400:'#2ba598', 500:'#0f8a7e', 600:'#0b6e65', 700:'#0a5851', 800:'#0a4642', 900:'#093a37' },
                signal: { 300:'#fcd34d', 400:'#fbbf24', 500:'#f59e0b', 600:'#d97706' } } } } };
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="h-full bg-ink-950 font-sans antialiased">
<div class="grid min-h-full lg:grid-cols-2">
    <section class="relative hidden overflow-hidden bg-ink-900 p-12 text-ink-200 lg:flex lg:flex-col lg:justify-between">
        <div class="grid-bg absolute inset-0 opacity-60"></div>
        <div class="relative flex items-center gap-3">
            <span class="grid h-10 w-10 place-items-center rounded-lg bg-brand-500 font-mono font-medium text-white">Q</span>
            <span class="text-lg font-semibold text-white">QueryBI <span class="text-signal-400">AI</span></span>
        </div>
        <div class="relative max-w-md">
            <p class="mb-3 font-mono text-xs uppercase tracking-widest text-brand-300">Texto → SQL → Resultado</p>
            <h2 class="text-3xl font-semibold leading-tight text-white">Pregunte a sus datos como le preguntaría a un colega.</h2>
            <div class="mt-8 rounded-xl border border-ink-700 bg-ink-950/70 p-4 font-mono text-[13px] leading-relaxed">
                <div class="text-ink-400">¿Cuánto vendimos por ciudad?</div>
                <div class="mt-3 text-brand-300">SELECT <span class="text-white">c.ciudad</span>, SUM(<span class="text-white">v.total</span>)</div>
                <div class="text-brand-300">FROM <span class="text-white">ventas v</span> JOIN <span class="text-white">clientes c</span></div>
                <div class="text-brand-300">&nbsp;&nbsp;ON <span class="text-white">c.id_cliente = v.id_cliente</span></div>
                <div class="text-brand-300">GROUP BY <span class="text-white">c.ciudad</span></div>
                <div class="mt-3 flex items-center gap-2 text-xs text-signal-400"><span class="h-1.5 w-1.5 rounded-full bg-signal-400"></span> validada · solo lectura</div>
            </div>
        </div>
        <p class="relative text-xs text-ink-500">La IA propone, el validador decide, la base responde en solo lectura.</p>
    </section>
    <section class="flex items-center justify-center bg-ink-50 px-6 py-12">
        <div class="w-full max-w-sm">@yield('content')</div>
    </section>
</div>
</body>
</html>
