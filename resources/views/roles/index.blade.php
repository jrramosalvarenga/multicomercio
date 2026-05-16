@extends('layouts.app')
@section('title', 'Roles y Permisos')
@section('breadcrumb')
    <li class="breadcrumb-item active">Roles y Permisos</li>
@endsection
@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">Roles y Permisos</h5>
    <a href="{{ route('roles.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nuevo Rol</a>
</div>

<div class="row g-3">
    @forelse($roles as $role)
    <div class="col-md-6">
        <div class="form-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h6 class="fw-bold mb-1">
                        {{ $role->name }}
                        @if($role->is_admin)<span class="badge bg-danger ms-1">Admin</span>@endif
                    </h6>
                    <p class="text-muted small mb-0">{{ $role->description ?? 'Sin descripción' }}</p>
                    <small class="text-muted">{{ $role->users_count }} usuario(s)</small>
                </div>
                <div class="d-flex gap-1">
                    <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    @if($role->users_count == 0)
                    <form action="{{ route('roles.destroy', $role) }}" method="POST" onsubmit="return confirm('¿Eliminar este rol?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                    @endif
                </div>
            </div>

            <div>
                <p class="text-muted small fw-semibold mb-2">PERMISOS ({{ $role->permissions->count() }})</p>
                @php $grouped = $role->permissions->groupBy('module'); @endphp
                @foreach($grouped as $module => $perms)
                <div class="mb-1">
                    <span class="badge bg-secondary me-1">{{ $module }}</span>
                    @foreach($perms as $p)<span class="badge bg-light text-dark border">{{ $p->action }}</span> @endforeach
                </div>
                @endforeach
                @if($role->permissions->isEmpty())<span class="text-muted small">Sin permisos asignados</span>@endif
            </div>
        </div>
    </div>
    @empty
    <div class="col-12"><div class="form-card text-center text-muted py-4">No hay roles creados</div></div>
    @endforelse
</div>
@endsection
