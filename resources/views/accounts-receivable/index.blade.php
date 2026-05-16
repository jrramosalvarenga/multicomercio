@extends('layouts.app')
@section('title', 'Cuentas por Cobrar')
@section('breadcrumb')
    <li class="breadcrumb-item active">Cuentas por Cobrar</li>
@endsection
@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">Cuentas por Cobrar</h5>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <p class="text-muted small mb-1">Total por Cobrar</p>
            <h4 class="fw-bold">${{ number_format($totals->total ?? 0, 2) }}</h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <p class="text-muted small mb-1">Cobrado</p>
            <h4 class="fw-bold text-success">${{ number_format($totals->paid ?? 0, 2) }}</h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <p class="text-muted small mb-1">Saldo Pendiente</p>
            <h4 class="fw-bold text-danger">${{ number_format($totals->balance ?? 0, 2) }}</h4>
        </div>
    </div>
</div>

<div class="form-card mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <input type="text" name="search" class="form-control" placeholder="Buscar por cliente..." value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
            <select name="customer_id" class="form-select select2">
                <option value="">Todos los clientes</option>
                @foreach($customers as $c)
                <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Estado</option>
                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pendiente</option>
                <option value="partial" {{ request('status') == 'partial' ? 'selected' : '' }}>Parcial</option>
                <option value="overdue" {{ request('status') == 'overdue' ? 'selected' : '' }}>Vencida</option>
                <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Pagada</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
            <a href="{{ route('accounts-receivable.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x"></i></a>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Factura</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Pagado</th>
                    <th class="text-end">Saldo</th>
                    <th>Vencimiento</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($receivables as $ar)
                @php
                    $sb = ['pending' => 'warning', 'partial' => 'info', 'paid' => 'success', 'overdue' => 'danger'];
                    $sl = ['pending' => 'Pendiente', 'partial' => 'Parcial', 'paid' => 'Pagada', 'overdue' => 'Vencida'];
                @endphp
                <tr class="{{ $ar->status === 'overdue' ? 'table-danger' : '' }}">
                    <td>
                        <a href="{{ route('customers.show', $ar->customer) }}" class="fw-semibold text-decoration-none">{{ $ar->customer->name }}</a>
                    </td>
                    <td>
                        <a href="{{ route('invoices.show', $ar->invoice) }}">{{ $ar->invoice->invoice_number }}</a>
                    </td>
                    <td class="text-end">${{ number_format($ar->total_amount, 2) }}</td>
                    <td class="text-end text-success">${{ number_format($ar->paid_amount, 2) }}</td>
                    <td class="text-end fw-bold text-danger">${{ number_format($ar->balance, 2) }}</td>
                    <td class="{{ $ar->due_date->isPast() && $ar->status !== 'paid' ? 'text-danger fw-semibold' : '' }}">
                        {{ $ar->due_date->format('d/m/Y') }}
                    </td>
                    <td><span class="badge bg-{{ $sb[$ar->status] ?? 'secondary' }} badge-status">{{ $sl[$ar->status] ?? $ar->status }}</span></td>
                    <td>
                        <a href="{{ route('accounts-receivable.show', $ar) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No se encontraron cuentas por cobrar</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($receivables->hasPages())
    <div class="d-flex justify-content-center p-3">{{ $receivables->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
