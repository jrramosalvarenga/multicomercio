@extends('layouts.app')
@section('title', 'Gastos')
@section('breadcrumb')
    <li class="breadcrumb-item active">Gastos</li>
@endsection
@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">Registro de Gastos</h5>
    <a href="{{ route('expenses.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nuevo Gasto</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="stat-card">
            <p class="text-muted small mb-1">Total Gastos Filtrados</p>
            <h4 class="fw-bold text-danger">${{ number_format($total, 2) }}</h4>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <input type="text" name="search" class="form-control" placeholder="Buscar descripción..." value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
            <select name="category_id" class="form-select">
                <option value="">Todas las categorías</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" placeholder="Desde">
        </div>
        <div class="col-md-2">
            <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" placeholder="Hasta">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
            <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x"></i></a>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Descripción</th><th>Categoría</th><th>Fecha</th><th>Método</th><th class="text-end">Monto</th><th>Registrado por</th><th></th></tr></thead>
            <tbody>
                @forelse($expenses as $expense)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $expense->description }}</div>
                        @if($expense->reference)<small class="text-muted">Ref: {{ $expense->reference }}</small>@endif
                    </td>
                    <td class="text-muted">{{ $expense->category?->name ?? '-' }}</td>
                    <td>{{ $expense->date->format('d/m/Y') }}</td>
                    <td><span class="badge bg-secondary">{{ ucfirst($expense->payment_method) }}</span></td>
                    <td class="text-end fw-bold text-danger">${{ number_format($expense->amount, 2) }}</td>
                    <td class="text-muted small">{{ $expense->user?->name ?? '-' }}</td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="{{ route('expenses.edit', $expense) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                            <form action="{{ route('expenses.destroy', $expense) }}" method="POST" onsubmit="return confirm('¿Eliminar este gasto?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No se encontraron gastos</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($expenses->hasPages())
    <div class="d-flex justify-content-center p-3">{{ $expenses->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
