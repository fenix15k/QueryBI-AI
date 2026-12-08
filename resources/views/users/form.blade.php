@extends('layouts.app')
@section('title', $user->exists ? 'Editar usuario' : 'Nuevo usuario')
@section('heading', $user->exists ? 'Editar usuario' : 'Nuevo usuario')

@section('content')
<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card card-pad mx-auto max-w-2xl space-y-4">
    @csrf
    @if ($user->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label" for="name">Nombre</label><input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required minlength="2" maxlength="120"><x-field-error name="name" /></div>
        <div><label class="label" for="email">Correo</label><input class="input" id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="190"><x-field-error name="email" /></div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label" for="password">Contraseña {{ $user->exists ? '(vacío = no cambiar)' : '' }}</label><input class="input" id="password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" @required(! $user->exists)>
            <p class="mt-1 text-xs text-ink-500">8 a 72 caracteres, con letras y números.</p><x-field-error name="password" /></div>
        <div><label class="label" for="role">Rol</label>
            <select class="select" id="role" name="role">@foreach (\App\Models\User::ROLES as $k => $l)<option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $l }}</option>@endforeach</select><x-field-error name="role" /></div>
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="rounded border-ink-300" @checked(old('is_active', $user->is_active))> Usuario activo</label>

    <div>
        <div class="label">Fuentes de datos permitidas (analistas)</div>
        <div class="grid gap-2 sm:grid-cols-2">
            @forelse ($sources as $s)
                <label class="flex items-center gap-2 rounded-lg border border-ink-100 px-3 py-2 text-sm"><input type="checkbox" name="sources[]" value="{{ $s->id }}" class="rounded border-ink-300" @checked(in_array($s->id, old('sources', $assigned)))> {{ $s->name }}</label>
            @empty
                <p class="text-sm text-ink-500">No hay fuentes registradas todavía.</p>
            @endforelse
        </div>
    </div>
    <div class="flex gap-3 pt-2"><button class="btn btn-primary">Guardar</button><a href="{{ route('users.index') }}" class="btn btn-ghost">Cancelar</a></div>
</form>
@endsection
