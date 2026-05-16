@extends('layouts.app')

@section('title', 'Categorías de Gastos')

@section('breadcrumb')
    <li class="breadcrumb-item active">Categorías de Gastos</li>
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">Categorías de Gastos e Ingresos</h5>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
        <i class="bi bi-plus-lg me-1"></i>Nueva Categoría
    </button>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="table-card">
            <div class="p-3 border-bottom d-flex align-items-center gap-2">
                <i class="bi bi-dash-circle text-danger fs-5"></i>
                <h6 class="fw-semibold mb-0">Categorías de Gastos</h6>
                <span class="badge bg-danger ms-auto">{{ $categories->where('type','expense')->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th class="text-center">Gastos</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories->where('type','expense') as $cat)
                        <tr>
                            <td class="fw-semibold">{{ $cat->name }}</td>
                            <td class="text-center">{{ $cat->expenses_count }}</td>
                            <td>
                                <span class="badge bg-{{ $cat->is_active ? 'success' : 'secondary' }}">
                                    {{ $cat->is_active ? 'Activa' : 'Inactiva' }}
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary"
                                    onclick="openEdit({{ $cat->id }}, '{{ addslashes($cat->name) }}', '{{ $cat->type }}', {{ $cat->is_active ? 'true' : 'false' }})">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                @if($cat->expenses_count == 0)
                                <form action="{{ route('expense-categories.destroy', $cat) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('¿Eliminar esta categoría?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Sin categorías de gastos</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="table-card">
            <div class="p-3 border-bottom d-flex align-items-center gap-2">
                <i class="bi bi-plus-circle text-success fs-5"></i>
                <h6 class="fw-semibold mb-0">Categorías de Ingresos</h6>
                <span class="badge bg-success ms-auto">{{ $categories->where('type','income')->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th class="text-center">Registros</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories->where('type','income') as $cat)
                        <tr>
                            <td class="fw-semibold">{{ $cat->name }}</td>
                            <td class="text-center">{{ $cat->expenses_count }}</td>
                            <td>
                                <span class="badge bg-{{ $cat->is_active ? 'success' : 'secondary' }}">
                                    {{ $cat->is_active ? 'Activa' : 'Inactiva' }}
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary"
                                    onclick="openEdit({{ $cat->id }}, '{{ addslashes($cat->name) }}', '{{ $cat->type }}', {{ $cat->is_active ? 'true' : 'false' }})">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                @if($cat->expenses_count == 0)
                                <form action="{{ route('expense-categories.destroy', $cat) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('¿Eliminar esta categoría?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Sin categorías de ingresos</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal Crear --}}
<div class="modal fade" id="createModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2 text-primary"></i>Nueva Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('expense-categories.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tipo *</label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="type" id="typeExpense" value="expense" checked>
                                <label class="form-check-label" for="typeExpense">
                                    <i class="bi bi-dash-circle text-danger me-1"></i>Gasto
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="type" id="typeIncome" value="income">
                                <label class="form-check-label" for="typeIncome">
                                    <i class="bi bi-plus-circle text-success me-1"></i>Ingreso
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nombre de la Categoría *</label>
                        <input type="text" name="name" class="form-control" placeholder="Ej: Servicios básicos, Alquiler..." required autofocus>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Crear</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Editar --}}
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil me-2 text-primary"></i>Editar Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tipo *</label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="type" id="editTypeExpense" value="expense">
                                <label class="form-check-label" for="editTypeExpense">
                                    <i class="bi bi-dash-circle text-danger me-1"></i>Gasto
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="type" id="editTypeIncome" value="income">
                                <label class="form-check-label" for="editTypeIncome">
                                    <i class="bi bi-plus-circle text-success me-1"></i>Ingreso
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nombre *</label>
                        <input type="text" name="name" id="editName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="editActive" value="1">
                            <label class="form-check-label" for="editActive">Categoría activa</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openEdit(id, name, type, isActive) {
    document.getElementById('editForm').action = '/expense-categories/' + id;
    document.getElementById('editName').value = name;
    document.getElementById('editActive').checked = isActive;
    document.querySelector(`input[name="type"][value="${type}"]`).closest('.modal') // fix
    document.getElementById(type === 'expense' ? 'editTypeExpense' : 'editTypeIncome').checked = true;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
@endpush
