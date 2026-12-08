<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\DataSource;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();

        if (! Auth::attempt(array_merge($credentials, ['is_active' => true]), $request->boolean('remember'))) {
            Audit::log('auth.login_failed', null, ['email' => $credentials['email']]);

            return back()->withErrors(['email' => 'Credenciales incorrectas o usuario desactivado.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->saveQuietly();
        Audit::log('auth.login');

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister()
    {
        abort_unless(config('querybi.allow_registration'), 404);

        return view('auth.register');
    }

    public function register(RegisterRequest $request)
    {
        abort_unless(config('querybi.allow_registration'), 404);

        $data = $request->validated();

        // Todo registro público es "analista": nunca se puede auto-asignar administrador.
        $user = User::create($data + ['role' => User::ROLE_ANALYST, 'is_active' => true]);
        $user->dataSources()->syncWithoutDetaching(DataSource::where('is_demo', true)->pluck('id'));

        Auth::login($user);
        $request->session()->regenerate();
        Audit::log('auth.register', $user);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Audit::log('auth.logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
