@extends('layouts.guest')
@section('title', 'Iniciar sesión')
@section('content')
    <h2 class="text-2xl font-semibold text-ink-900">Iniciar sesión</h2>
    <p class="mt-1 text-sm text-ink-500">Ingrese con su cuenta para consultar sus datos.</p>

    <form method="POST" action="{{ route('login.attempt') }}" class="mt-8 space-y-4">
        @csrf
        <div>
            <label class="label" for="email">Correo</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">Contraseña</label>
            <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
        </div>
        <label class="flex items-center gap-2 text-sm text-ink-600"><input type="checkbox" name="remember" class="rounded border-ink-300"> Mantener la sesión iniciada</label>
        <button class="btn btn-primary w-full">Entrar</button>
    </form>

    @if (config('querybi.allow_registration'))
        <p class="mt-6 text-center text-sm text-ink-500">¿No tiene cuenta? <a class="font-semibold text-brand-600 hover:underline" href="{{ route('register') }}">Regístrese</a></p>
    @endif
@endsection
