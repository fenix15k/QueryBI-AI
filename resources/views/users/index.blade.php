@extends('layouts.app')
@section('title', 'Usuarios')
@section('heading', 'Usuarios y roles')
@section('actions')<a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">Nuevo usuario</a>@endsection

@section('content')
<form method="GET" class="mb-4 flex gap-2"><input class="input max-w-xs" name="q" value="{{ request('q') }}" placeholder="Buscar nombre o correo…"><button class="btn btn-dark">Buscar</button></form>
<div class="card overflow-hidden">
    <div class="scroll-x">
        <table class="tbl">
            <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th class="num">Consultas</th><th>Último acceso</th><th></th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td class="font-medium text-ink-900">{{ $u->name }}</td>
                    <td>{{ $u->email }}</td>
                    <td><span class="badge {{ $u->isAdmin() ? 'badge-info' : 'badge-mute' }}">{{ $u->roleLabel() }}</span></td>
                    <td><span class="badge {{ $u->is_active ? 'badge-ok' : 'badge-bad' }}">{{ $u->is_active ? 'Activo' : 'Desactivado' }}</span></td>
                    <td class="num">{{ $u->queries_count }}</td>
                    <td class="text-ink-500">{{ $u->last_login_at?->diffForHumans() ?? '—' }}</td>
                    <td class="whitespace-nowrap text-right">
                        <a class="btn btn-ghost btn-sm" href="{{ route('users.edit', $u) }}">Editar</a>
                        @if ($u->id !== auth()->id())
                            <form method="POST" action="{{ route('users.destroy', $u) }}" class="inline" onsubmit="return confirm('¿Eliminar a {{ $u->name }}? Se borrará también su historial.')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Eliminar</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="border-t border-ink-100 px-4 py-3">{{ $users->links() }}</div>
</div>
@endsection
