@extends('layouts.app')

@section('title', 'Clientes')

@section('breadcrumb')
    <li class="breadcrumb-item active">Clientes</li>
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">Clientes</h5>
    <a href="{{ route('customers.create') }}" class="btn btn-primary">
        <i class="bi bi-person-plus me-1"></i>Nuevo Cliente
    </a>
</div>

<div class="form-card mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-6">
            <input type="text" name="search" class="form-control" placeholder="Buscar por nombre, cédula o teléfono..." value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Estado</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Activos</option>
                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactivos</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
            <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x"></i></a>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Documento</th>
                    <th>Teléfono</th>
                    <th>Tipo Pago</th>
                    <th class="text-end">Límite Crédito</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $customer->name }}</div>
                        @if($customer->email)<div class="text-muted small">{{ $customer->email }}</div>@endif
                    </td>
                    <td class="text-muted small">
                        {{ $customer->document_number ?? '-' }}
                        <div class="text-muted" style="font-size:0.7rem">{{ ucfirst($customer->document_type) }}</div>
                    </td>
                    <td class="text-muted">{{ $customer->phone ?? '-' }}</td>
                    <td>
                        <span class="badge bg-{{ $customer->payment_type === 'credit' ? 'info' : ($customer->payment_type === 'cash' ? 'secondary' : 'primary') }}">
                            {{ ['cash' => 'Contado', 'credit' => 'Crédito', 'both' => 'Ambos'][$customer->payment_type] }}
                        </span>
                    </td>
                    <td class="text-end">${{ number_format($customer->credit_limit, 2) }}</td>
                    <td><span class="badge bg-{{ $customer->is_active ? 'success' : 'secondary' }}">{{ $customer->is_active ? 'Activo' : 'Inactivo' }}</span></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="{{ route('customers.show', $customer) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No se encontraron clientes</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($customers->hasPages())
    <div class="d-flex justify-content-center p-3">{{ $customers->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
