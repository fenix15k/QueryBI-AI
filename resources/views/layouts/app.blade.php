<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') · QueryBI AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['"Schibsted Grotesk"', 'ui-sans-serif', 'system-ui', 'sans-serif'], mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'] },
            colors: {
                ink: { 50:'#f3f5f7', 100:'#e5e9ee', 200:'#cdd5de', 300:'#a9b5c3', 400:'#7d8c9f', 500:'#5b6b80', 600:'#445367', 700:'#2f3c4e', 800:'#1d2836', 900:'#111924', 950:'#0b121b' },
                brand: { 50:'#e8f7f5', 100:'#c6ece7', 200:'#8fd9d0', 300:'#55c0b5', 400:'#2ba598', 500:'#0f8a7e', 600:'#0b6e65', 700:'#0a5851', 800:'#0a4642', 900:'#093a37' },
                signal: { 300:'#fcd34d', 400:'#fbbf24', 500:'#f59e0b', 600:'#d97706' },
            } } } };
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>
<body class="h-full bg-ink-50 font-sans text-ink-800 antialiased">
@php
    $u = auth()->user();
    $nav = [
        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Panel', 'icon' => 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z'],
        ['route' => 'queries.create', 'match' => 'queries.create', 'label' => 'Consultar', 'icon' => 'M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z'],
        ['route' => 'queries.index', 'match' => 'queries.index|queries.show', 'label' => 'Historial', 'icon' => 'M12 8v4l3 3M3 12a9 9 0 109-9 9 9 0 00-7.5 4M3 4v4h4'],
        ['route' => 'reports.index', 'match' => 'reports.*', 'label' => 'Reportes', 'icon' => 'M4 20V10m6 10V4m6 16v-7m4 7H2'],
    ];
    $adminNav = [
        ['route' => 'sources.index', 'match' => 'sources.*', 'label' => 'Fuentes y esquema', 'icon' => 'M4 7c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3zm0 0v5c0 1.7 3.6 3 8 3s8-1.3 8-3V7M4 12v5c0 1.7 3.6 3 8 3s8-1.3 8-3v-5'],
        ['route' => 'experiments.index', 'match' => 'experiments.*', 'label' => 'Experimentos', 'icon' => 'M9 3v6L4 19a2 2 0 001.7 3h12.6A2 2 0 0020 19l-5-10V3M8 3h8'],
        ['route' => 'users.index', 'match' => 'users.*', 'label' => 'Usuarios', 'icon' => 'M17 20v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2m18 0v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8M10 10a4 4 0 100-8 4 4 0 000 8z'],
        ['route' => 'audit.index', 'match' => 'audit.*', 'label' => 'Auditoría', 'icon' => 'M9 12l2 2 4-4m5.6-1.4A12 12 0 0112 3 12 12 0 013.4 6.6 12 12 0 004 12c0 5 3.4 9.3 8 10 4.6-.7 8-5 8-10 0-1.2-.1-2.4-.4-3.4z'],
    ];
@endphp

<div x-data="{ open: false }" class="min-h-full lg:flex">
    {{-- Barra lateral --}}
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-ink-900 text-ink-200 transition-transform lg:static lg:translate-x-0"
           :class="{ 'translate-x-0': open }">
        <div class="flex items-center gap-3 px-5 py-5">
            <span class="grid h-9 w-9 place-items-center rounded-lg bg-brand-500 font-mono text-sm font-medium text-white">Q</span>
            <div class="leading-tight">
                <div class="text-[15px] font-semibold text-white">QueryBI <span class="text-signal-400">AI</span></div>
                <div class="text-xs text-ink-400">Datos en lenguaje natural</div>
            </div>
        </div>
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-2 text-sm">
            @foreach ($nav as $item)
                <a href="{{ route($item['route']) }}" class="nav-link {{ request()->routeIs(...explode('|', $item['match'])) ? 'is-active' : '' }}">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $item['icon'] }}"/></svg>{{ $item['label'] }}
                </a>
            @endforeach
            @if ($u->isAdmin())
                <div class="px-3 pb-1 pt-5 text-[11px] font-semibold uppercase tracking-wider text-ink-500">Administración</div>
                @foreach ($adminNav as $item)
                    <a href="{{ route($item['route']) }}" class="nav-link {{ request()->routeIs(...explode('|', $item['match'])) ? 'is-active' : '' }}">
                        <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $item['icon'] }}"/></svg>{{ $item['label'] }}
                    </a>
                @endforeach
            @endif
        </nav>
        <div class="border-t border-ink-800 p-3">
            <a href="{{ route('profile.show') }}" class="flex items-center gap-3 rounded-lg px-2 py-2 hover:bg-ink-800">
                <span class="grid h-8 w-8 place-items-center rounded-full bg-ink-700 text-sm font-semibold text-white">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-sm font-medium text-white">{{ $u->name }}</span>
                    <span class="block text-xs text-ink-400">{{ $u->roleLabel() }}</span>
                </span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="mt-1">@csrf
                <button class="w-full rounded-lg px-3 py-2 text-left text-sm text-ink-400 hover:bg-ink-800 hover:text-white">Cerrar sesión</button>
            </form>
        </div>
    </aside>
    <div x-show="open" x-cloak class="fixed inset-0 z-30 bg-ink-950/50 lg:hidden" @click="open = false"></div>

    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-ink-100 bg-white/90 px-4 py-3 backdrop-blur lg:px-8">
            <button class="rounded-md p-2 text-ink-600 hover:bg-ink-100 lg:hidden" @click="open = true" aria-label="Abrir menú">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <h1 class="text-lg font-semibold text-ink-900">@yield('heading')</h1>
            <div class="ml-auto">@yield('actions')</div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-6 lg:px-8">
            @if (session('status'))
                <div class="mb-5 flex items-start gap-3 rounded-lg border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800" role="status">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>{{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <ul class="list-inside list-disc space-y-0.5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
