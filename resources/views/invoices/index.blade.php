@extends('layouts.app')

@section('title', 'Facturas')

@section('breadcrumb')
    <li class="breadcrumb-item active">Facturas</li>
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">Facturas</h5>
    <a href="{{ route('invoices.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Nueva Factura
    </a>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <p class="text-muted small mb-1">Total Facturado</p>
            <h4 class="fw-bold text-primary">${{ number_format($totals->total_amount ?? 0, 2) }}</h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <p class="text-muted small mb-1">Total Cobrado</p>
            <h4 class="fw-bold text-success">${{ number_format($totals->total_paid ?? 0, 2) }}</h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <p class="text-muted small mb-1">Saldo Pendiente</p>
            <h4 class="fw-bold text-warning">${{ number_format($totals->total_balance ?? 0, 2) }}</h4>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="form-card mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <input type="text" name="search" class="form-control" placeholder="Buscar por número o cliente..." value="{{ request('search') }}">
        </div>
        <div class="col-md-2">
            <select name="type" class="form-select">
                <option value="">Tipo</option>
                <option value="cash" {{ request('type') == 'cash' ? 'selected' : '' }}>Contado</option>
                <option value="credit" {{ request('type') == 'credit' ? 'selected' : '' }}>Crédito</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Estado</option>
                <option value="issued" {{ request('status') == 'issued' ? 'selected' : '' }}>Emitida</option>
                <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Pagada</option>
                <option value="partial" {{ request('status') == 'partial' ? 'selected' : '' }}>Parcial</option>
                <option value="overdue" {{ request('status') == 'overdue' ? 'selected' : '' }}>Vencida</option>
                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelada</option>
            </select>
        </div>
        <div class="col-md-2">
            <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
        </div>
        <div class="col-md-2">
            <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
            <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x"></i></a>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>N° Factura</th>
                    <th>Cliente</th>
                    <th>Tipo</th>
                    <th>Fecha</th>
                    <th>Vencimiento</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Saldo</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                @php
                    $statusBadge = ['paid' => 'success', 'issued' => 'primary', 'partial' => 'warning', 'overdue' => 'danger', 'cancelled' => 'secondary', 'draft' => 'secondary'];
                    $statusLabel = ['paid' => 'Pagada', 'issued' => 'Emitida', 'partial' => 'Parcial', 'overdue' => 'Vencida', 'cancelled' => 'Cancelada', 'draft' => 'Borrador'];
                @endphp
                <tr>
                    <td><a href="{{ route('invoices.show', $invoice) }}" class="fw-semibold text-decoration-none">{{ $invoice->invoice_number ?? '#'.$invoice->id }}</a></td>
                    <td>{{ $invoice->customer?->name ?? 'Consumidor Final' }}</td>
                    <td><span class="badge bg-{{ $invoice->isCredit() ? 'info' : 'secondary' }}">{{ $invoice->isCredit() ? 'Crédito' : 'Contado' }}</span></td>
                    <td>{{ $invoice->issue_date?->format('d/m/Y') }}</td>
                    <td>{{ $invoice->due_date?->format('d/m/Y') ?? '-' }}</td>
                    <td class="text-end fw-semibold">${{ number_format($invoice->total, 2) }}</td>
                    <td class="text-end {{ $invoice->balance > 0 ? 'text-warning fw-semibold' : '' }}">${{ number_format($invoice->balance, 2) }}</td>
                    <td><span class="badge bg-{{ $statusBadge[$invoice->status] ?? 'secondary' }} badge-status">{{ $statusLabel[$invoice->status] ?? $invoice->status }}</span></td>
                    <td>
                        <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center text-muted py-4">No se encontraron facturas</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($invoices->hasPages())
    <div class="d-flex justify-content-center p-3">
        {{ $invoices->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
