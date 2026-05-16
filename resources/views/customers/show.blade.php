@extends('layouts.app')
@section('title', $customer->name)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customers.index') }}">Clientes</a></li>
    <li class="breadcrumb-item active">{{ $customer->name }}</li>
@endsection
@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h5 class="fw-bold mb-1">{{ $customer->name }}</h5>
        <span class="badge bg-{{ $customer->is_active ? 'success' : 'secondary' }}">{{ $customer->is_active ? 'Activo' : 'Inactivo' }}</span>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('customers.statement', $customer) }}" class="btn btn-outline-info btn-sm">
            <i class="bi bi-file-text me-1"></i>Estado de Cuenta
        </a>
        <a href="{{ route('customers.edit', $customer) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil me-1"></i>Editar
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-4">
        <div class="form-card mb-3">
            <h6 class="fw-semibold mb-3">Información</h6>
            <div class="mb-2"><span class="text-muted small">Documento:</span><div class="fw-semibold">{{ $customer->document_number ?? '-' }} ({{ ucfirst($customer->document_type) }})</div></div>
            <div class="mb-2"><span class="text-muted small">Teléfono:</span><div class="fw-semibold">{{ $customer->phone ?? '-' }}</div></div>
            <div class="mb-2"><span class="text-muted small">Email:</span><div class="fw-semibold">{{ $customer->email ?? '-' }}</div></div>
            <div class="mb-2"><span class="text-muted small">Dirección:</span><div class="fw-semibold">{{ $customer->address ?? '-' }}</div></div>
            <div class="mb-2"><span class="text-muted small">Tipo de Pago:</span><div class="fw-semibold">{{ ['cash' => 'Solo Contado', 'credit' => 'Solo Crédito', 'both' => 'Contado y Crédito'][$customer->payment_type] }}</div></div>
            <div><span class="text-muted small">Límite Crédito:</span><div class="fw-bold text-primary">${{ number_format($customer->credit_limit, 2) }}</div></div>
        </div>

        @php $debt = $customer->total_debt; @endphp
        @if($debt > 0)
        <div class="form-card border-warning border-opacity-50">
            <h6 class="fw-semibold mb-2 text-warning"><i class="bi bi-exclamation-triangle me-1"></i>Deuda Pendiente</h6>
            <h4 class="text-warning fw-bold">${{ number_format($debt, 2) }}</h4>
            <a href="{{ route('accounts-receivable.index', ['customer_id' => $customer->id]) }}" class="btn btn-warning btn-sm w-100">Ver Cuentas</a>
        </div>
        @endif
    </div>

    <div class="col-md-8">
        <!-- Pending AR -->
        @if($customer->accountsReceivable->count() > 0)
        <div class="table-card mb-3">
            <div class="p-3 border-bottom"><h6 class="fw-semibold mb-0 text-warning"><i class="bi bi-clock me-2"></i>Cuentas por Cobrar Pendientes</h6></div>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Factura</th><th>Total</th><th>Saldo</th><th>Vencimiento</th><th>Estado</th></tr></thead>
                    <tbody>
                        @foreach($customer->accountsReceivable as $ar)
                        <tr>
                            <td><a href="{{ route('invoices.show', $ar->invoice) }}">{{ $ar->invoice->invoice_number }}</a></td>
                            <td>${{ number_format($ar->total_amount, 2) }}</td>
                            <td class="fw-semibold text-danger">${{ number_format($ar->balance, 2) }}</td>
                            <td class="{{ $ar->due_date->isPast() ? 'text-danger' : '' }}">{{ $ar->due_date->format('d/m/Y') }}</td>
                            <td><span class="badge bg-{{ $ar->status === 'overdue' ? 'danger' : 'warning' }}">{{ ucfirst($ar->status) }}</span></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Recent Invoices -->
        <div class="table-card">
            <div class="p-3 border-bottom"><h6 class="fw-semibold mb-0"><i class="bi bi-receipt me-2 text-primary"></i>Últimas Facturas</h6></div>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>N° Factura</th><th>Tipo</th><th class="text-end">Total</th><th>Estado</th><th>Fecha</th></tr></thead>
                    <tbody>
                        @forelse($customer->invoices as $invoice)
                        @php $sb = ['paid'=>'success','issued'=>'primary','partial'=>'warning','overdue'=>'danger','cancelled'=>'secondary']; @endphp
                        <tr>
                            <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a></td>
                            <td><span class="badge bg-{{ $invoice->isCredit() ? 'info' : 'secondary' }} badge-status">{{ $invoice->isCredit() ? 'Crédito' : 'Contado' }}</span></td>
                            <td class="text-end fw-semibold">${{ number_format($invoice->total, 2) }}</td>
                            <td><span class="badge bg-{{ $sb[$invoice->status] ?? 'secondary' }} badge-status">{{ $invoice->status }}</span></td>
                            <td class="text-muted small">{{ $invoice->issue_date?->format('d/m/Y') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Sin facturas</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
