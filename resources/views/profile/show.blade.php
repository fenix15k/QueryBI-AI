@extends('layouts.app')
@section('title', 'Mi perfil')
@section('heading', 'Mi perfil')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="card card-pad">
        <div class="flex items-center gap-4">
            <span class="grid h-14 w-14 place-items-center rounded-full bg-brand-500 text-xl font-semibold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <div><div class="text-lg font-semibold text-ink-900">{{ $user->name }}</div><div class="text-sm text-ink-500">{{ $user->email }} · {{ $user->roleLabel() }}</div></div>
        </div>
    </div>

    <form method="POST" action="{{ route('profile.update') }}" class="card card-pad space-y-4">
        @csrf @method('PUT')
        <h2 class="text-sm font-semibold text-ink-900">Datos personales</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label" for="pname">Nombre</label><input class="input" id="pname" name="name" value="{{ old('name', $user->name) }}" required minlength="2" maxlength="120" autocomplete="name"><x-field-error name="name" /></div>
            <div><label class="label" for="pemail">Correo</label><input class="input" id="pemail" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="190" autocomplete="email"><x-field-error name="email" /></div>
        </div>
        <button class="btn btn-primary btn-sm">Guardar datos</button>
    </form>

    <div class="card card-pad">
        <h2 class="text-sm font-semibold text-ink-900">Token de API</h2>
        <p class="mt-1 text-sm text-ink-500">Para usar la API REST desde otras aplicaciones: <code class="font-mono text-xs">Authorization: Bearer &lt;token&gt;</code> en <code class="font-mono text-xs">{{ url('/api/v1') }}</code>. Solo se muestra una vez.</p>
        @if (session('new_token'))
            <div class="mt-4 rounded-lg border border-brand-300 bg-brand-50 p-4">
                <div class="text-xs font-semibold text-brand-800">Copie su token ahora; no volverá a mostrarse:</div>
                <code class="mt-2 block break-all rounded bg-white px-3 py-2 font-mono text-sm text-ink-900">{{ session('new_token') }}</code>
            </div>
        @endif
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <form method="POST" action="{{ route('profile.token') }}">@csrf<button class="btn btn-dark btn-sm">{{ $user->api_token_hash ? 'Regenerar token' : 'Generar token' }}</button></form>
            @if ($user->api_token_hash)
                <form method="POST" action="{{ route('profile.token.revoke') }}">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Revocar</button></form>
                <span class="text-xs text-ink-500">Último uso: {{ $user->api_token_last_used_at?->diffForHumans() ?? 'nunca' }}</span>
            @endif
        </div>
        <pre class="sql-block mt-5 !text-[12px]">curl -X POST {{ url('/api/v1/queries') }} \
  -H "Authorization: Bearer TU_TOKEN" -H "Content-Type: application/json" \
  -d '{"data_source_id": 1, "question": "¿Cuántos clientes hay por ciudad?"}'</pre>
    </div>

    <form method="POST" action="{{ route('profile.password') }}" class="card card-pad space-y-4">
        @csrf @method('PUT')
        <h2 class="text-sm font-semibold text-ink-900">Cambiar contraseña</h2>
        <div><label class="label" for="cp">Contraseña actual</label><input class="input" id="cp" type="password" name="current_password" required autocomplete="current-password"><x-field-error name="current_password" /></div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label" for="np">Nueva contraseña</label><input class="input" id="np" type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"><p class="mt-1 text-xs text-ink-500">8 a 72 caracteres, con letras y números.</p><x-field-error name="password" /></div>
            <div><label class="label" for="np2">Repetir</label><input class="input" id="np2" type="password" name="password_confirmation" required minlength="8" maxlength="72" autocomplete="new-password"></div>
        </div>
        <button class="btn btn-primary btn-sm">Actualizar contraseña</button>
    </form>
</div>
@endsection
