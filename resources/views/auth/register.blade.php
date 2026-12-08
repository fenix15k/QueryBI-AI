@extends('layouts.guest')
@section('title', 'Crear cuenta')
@section('content')
    <h2 class="text-2xl font-semibold text-ink-900">Crear cuenta</h2>
    <p class="mt-1 text-sm text-ink-500">Las cuentas nuevas tienen rol de analista.</p>

    <form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-4">
        @csrf
        <div>
            <label class="label" for="name">Nombre</label>
            <input class="input" id="name" name="name" value="{{ old('name') }}" required autofocus minlength="2" maxlength="120" autocomplete="name">
            @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="email">Correo</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email">
            @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">Contraseña</label>
            <input class="input" id="password" type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
            <p class="mt-1 text-xs text-ink-500">8 a 72 caracteres, con letras y números.</p>
            @error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">Repetir contraseña</label>
            <input class="input" id="password_confirmation" type="password" name="password_confirmation" required minlength="8" maxlength="72" autocomplete="new-password">
        </div>
        <button class="btn btn-primary w-full">Crear cuenta</button>
    </form>
    <p class="mt-6 text-center text-sm text-ink-500">¿Ya tiene cuenta? <a class="font-semibold text-brand-600 hover:underline" href="{{ route('login') }}">Inicie sesión</a></p>
@endsection
