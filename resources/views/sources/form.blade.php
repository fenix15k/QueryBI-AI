@extends('layouts.app')
@section('title', $source->exists ? 'Editar fuente' : 'Nueva fuente')
@section('heading', $source->exists ? 'Editar fuente de datos' : 'Nueva fuente de datos')

@section('content')
<form method="POST" action="{{ $source->exists ? route('sources.update', $source) : route('sources.store') }}" class="card card-pad mx-auto max-w-2xl space-y-4">
    @csrf
    @if ($source->exists) @method('PUT') @endif

    <div><label class="label" for="name">Nombre</label><input class="input" id="name" name="name" value="{{ old('name', $source->name) }}" required minlength="3" maxlength="120"><x-field-error name="name" /></div>
    <div><label class="label" for="description">Descripción</label><textarea class="textarea" id="description" name="description" rows="2" maxlength="500">{{ old('description', $source->description) }}</textarea><x-field-error name="description" /></div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="sm:col-span-2"><label class="label" for="host">Servidor</label><input class="input font-mono" id="host" name="host" value="{{ old('host', $source->host) }}" required maxlength="190" pattern="[A-Za-z0-9.\-_]+" title="Letras, números, punto, guion y guion bajo" placeholder="mysql"><x-field-error name="host" /></div>
        <div><label class="label" for="port">Puerto</label><input class="input font-mono" id="port" type="number" name="port" min="1" max="65535" value="{{ old('port', $source->port) }}" required><x-field-error name="port" /></div>
    </div>
    <div><label class="label" for="database">Base de datos</label><input class="input font-mono" id="database" name="database" value="{{ old('database', $source->database) }}" required maxlength="120" pattern="[A-Za-z0-9_$\-]+" title="Letras, números, guion, guion bajo y $"><x-field-error name="database" /></div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label" for="username">Usuario</label><input class="input font-mono" id="username" name="username" value="{{ old('username', $source->username) }}" required maxlength="120" pattern="[A-Za-z0-9_.@\-]+" title="Letras, números, punto, guion, guion bajo y arroba" autocomplete="off"><x-field-error name="username" /></div>
        <div><label class="label" for="password">Contraseña</label><input class="input font-mono" id="password" type="password" name="password" autocomplete="new-password" maxlength="190" placeholder="{{ $source->exists ? '•••••• (vacío = conservar)' : '' }}"><x-field-error name="password" /></div>
    </div>

    <div class="rounded-lg border border-signal-300 bg-signal-400/10 px-4 py-3 text-sm text-signal-600">
        <b>Recomendado:</b> use un usuario de base de datos con permiso <b>solo SELECT</b> sobre las tablas necesarias. Además del validador SQL, es la defensa definitiva contra consultas peligrosas. La contraseña se guarda cifrada.
    </div>

    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="rounded border-ink-300" @checked(old('is_active', $source->is_active))> Fuente activa</label>

    <div class="flex gap-3 pt-2"><button class="btn btn-primary">Guardar</button><a href="{{ $source->exists ? route('sources.show', $source) : route('sources.index') }}" class="btn btn-ghost">Cancelar</a></div>
</form>
@endsection
