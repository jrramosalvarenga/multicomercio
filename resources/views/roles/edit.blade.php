@extends('layouts.app')
@section('title', 'Editar Rol')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Roles</a></li>
    <li class="breadcrumb-item active">{{ $role->name }}</li>
@endsection
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <h5 class="fw-bold mb-4">Editar Rol: {{ $role->name }}</h5>
        <form action="{{ route('roles.update', $role) }}" method="POST" class="form-card">
            @csrf @method('PUT')
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Nombre *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $role->name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Descripción</label>
                    <input type="text" name="description" class="form-control" value="{{ old('description', $role->description) }}">
                </div>
            </div>

            <h6 class="fw-semibold mb-3">Permisos</h6>
            <div class="mb-3">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAll()">Seleccionar todos</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deselectAll()">Quitar todos</button>
            </div>

            @foreach($permissions as $module => $modulePerms)
            <div class="border rounded p-3 mb-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-semibold mb-0 text-capitalize">{{ $module }}</h6>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0" onclick="toggleModule('{{ $module }}')">Toggle</button>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($modulePerms as $perm)
                    <div class="form-check">
                        <input class="form-check-input perm-{{ $module }}" type="checkbox" name="permissions[]"
                               id="perm{{ $perm->id }}" value="{{ $perm->id }}" {{ in_array($perm->id, $rolePermissions) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="perm{{ $perm->id }}">{{ ucfirst($perm->action) }}</label>
                    </div>
                    @endforeach
                </div>
            </div>
            @endforeach

            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
function selectAll() { document.querySelectorAll('input[name="permissions[]"]').forEach(c => c.checked = true); }
function deselectAll() { document.querySelectorAll('input[name="permissions[]"]').forEach(c => c.checked = false); }
function toggleModule(module) {
    const checks = document.querySelectorAll('.perm-' + module);
    const allChecked = Array.from(checks).every(c => c.checked);
    checks.forEach(c => c.checked = !allChecked);
}
</script>
@endpush
