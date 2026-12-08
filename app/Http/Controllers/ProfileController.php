<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    /** Actualiza nombre y correo propios (el rol y el estado solo los cambia un administrador). */
    public function update(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $user->update($request->validated());
        Audit::log('profile.updated', $user);

        return back()->with('status', 'Datos personales actualizados.');
    }

    public function generateToken(Request $request)
    {
        $plain = 'qbi_'.Str::random(40);
        $request->user()->forceFill(['api_token_hash' => hash('sha256', $plain), 'api_token_last_used_at' => null])->save();
        Audit::log('profile.token_generated');

        // El token solo se muestra una vez; en la base queda únicamente su hash.
        return back()->with('new_token', $plain);
    }

    public function revokeToken(Request $request)
    {
        $request->user()->forceFill(['api_token_hash' => null])->save();
        Audit::log('profile.token_revoked');

        return back()->with('status', 'Token revocado.');
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        $data = $request->validated();
        if (! Hash::check($data['current_password'], $request->user()->password)) {
            return back()->withErrors(['current_password' => 'La contraseña actual no es correcta.']);
        }
        $request->user()->update(['password' => $data['password']]);
        Audit::log('profile.password_changed');

        return back()->with('status', 'Contraseña actualizada.');
    }
}
