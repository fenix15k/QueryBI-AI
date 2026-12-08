<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\DataSource;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::withCount('queries')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->input('q').'%')->orWhere('email', 'like', '%'.$request->input('q').'%')))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('users.index', ['users' => $users]);
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => 'analyst', 'is_active' => true]), 'sources' => DataSource::orderBy('name')->get(['id', 'name']), 'assigned' => []]);
    }

    public function store(UserRequest $request)
    {
        $data = $request->validated();
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'role' => $data['role'], 'is_active' => $request->boolean('is_active', true)]);
        $user->dataSources()->sync($data['sources'] ?? []);
        Audit::log('user.created', $user, ['role' => $user->role]);

        return redirect()->route('users.index')->with('status', 'Usuario creado.');
    }

    public function edit(User $user)
    {
        return view('users.form', ['user' => $user, 'sources' => DataSource::orderBy('name')->get(['id', 'name']), 'assigned' => $user->dataSources()->pluck('data_sources.id')->all()]);
    }

    public function update(UserRequest $request, User $user)
    {
        $data = $request->validated();
        $active = $request->boolean('is_active');

        // Nunca dejar el sistema sin un administrador activo
        $losesAdmin = $user->isAdmin() && $user->is_active && ($data['role'] !== User::ROLE_ADMIN || ! $active);
        if ($losesAdmin && User::where('role', User::ROLE_ADMIN)->where('is_active', true)->count() <= 1) {
            return back()->withErrors(['role' => 'Debe existir al menos un administrador activo.'])->withInput();
        }
        if ($user->id === $request->user()->id && ($data['role'] !== User::ROLE_ADMIN || ! $active)) {
            return back()->withErrors(['role' => 'No puede quitarse a sí mismo el rol de administrador ni desactivarse.'])->withInput();
        }

        $fill = ['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role'], 'is_active' => $active];
        if (! empty($data['password'])) {
            $fill['password'] = $data['password'];
        }
        $user->update($fill);
        $user->dataSources()->sync($data['sources'] ?? []);
        Audit::log('user.updated', $user, ['role' => $user->role, 'active' => $user->is_active]);

        return redirect()->route('users.index')->with('status', 'Usuario actualizado.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'No puede eliminar su propia cuenta.']);
        }
        if ($user->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            return back()->withErrors(['user' => 'No se puede eliminar al único administrador.']);
        }
        Audit::log('user.deleted', $user, ['email' => $user->email]);
        $user->delete();

        return redirect()->route('users.index')->with('status', 'Usuario eliminado.');
    }
}
