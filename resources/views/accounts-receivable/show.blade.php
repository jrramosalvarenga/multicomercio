@extends('layouts.app')
@section('title', 'Cuenta por Cobrar')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('accounts-receivable.index') }}">Cuentas por Cobrar</a></li>
    <li class="breadcrumb-item active">Detalle</li>
@endsection
@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="form-card mb-3">
            <h6 class="fw-semibold mb-3">Resumen</h6>
            <div class="mb-2"><span class="text-muted small">Cliente</span><div class="fw-semibold">{{ $accountReceivable->customer->name }}</div></div>
            <div class="mb-2"><span class="text-muted small">Factura</span><div><a href="{{ route('invoices.show', $accountReceivable->invoice) }}">{{ $accountReceivable->invoice->invoice_number }}</a></div></div>
            <div class="mb-2"><span class="text-muted small">Vencimiento</span><div class="fw-semibold {{ $accountReceivable->due_date->isPast() && $accountReceivable->status !== 'paid' ? 'text-danger' : '' }}">{{ $accountReceivable->due_date->format('d/m/Y') }}</div></div>
            <hr>
            <div class="d-flex justify-content-between mb-1"><span class="text-muted">Total</span><span class="fw-semibold">${{ number_format($accountReceivable->total_amount, 2) }}</span></div>
            <div class="d-flex justify-content-between mb-1"><span class="text-muted">Pagado</span><span class="text-success">${{ number_format($accountReceivable->paid_amount, 2) }}</span></div>
            <div class="d-flex justify-content-between fw-bold"><span>Saldo</span><span class="text-danger">${{ number_format($accountReceivable->balance, 2) }}</span></div>

            @if($accountReceivable->balance > 0)
            <button class="btn btn-success w-100 mt-3" data-bs-toggle="modal" data-bs-target="#payModal">
                <i class="bi bi-cash me-1"></i>Registrar Pago
            </button>
            @endif
        </div>
    </div>

    <div class="col-md-8">
        <div class="table-card">
            <div class="p-3 border-bottom"><h6 class="fw-semibold mb-0">Historial de Pagos</h6></div>
            <table class="table">
                <thead><tr><th>Fecha</th><th>Monto</th><th>Método</th><th>Referencia</th><th>Usuario</th></tr></thead>
                <tbody>
                    @forelse($accountReceivable->payments as $pay)
                    <tr>
                        <td>{{ $pay->payment_date->format('d/m/Y') }}</td>
                        <td class="fw-semibold text-success">${{ number_format($pay->amount, 2) }}</td>
                        <td>{{ ucfirst($pay->method) }}</td>
                        <td class="text-muted">{{ $pay->reference ?? '-' }}</td>
                        <td class="text-muted">{{ $pay->user?->name ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Sin pagos registrados</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($accountReceivable->balance > 0)
<div class="modal fade" id="payModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Registrar Pago</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <form action="{{ route('accounts-receivable.payment', $accountReceivable) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Monto (Saldo: ${{ number_format($accountReceivable->balance, 2) }})</label>
                        <input type="number" name="amount" class="form-control" step="0.01" min="0.01" max="{{ $accountReceivable->balance }}" value="{{ $accountReceivable->balance }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Método</label>
                        <select name="method" class="form-select">
                            <option value="cash">Efectivo</option>
                            <option value="card">Tarjeta</option>
                            <option value="transfer">Transferencia</option>
                            <option value="check">Cheque</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fecha</label>
                        <input type="date" name="payment_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Referencia</label>
                        <input type="text" name="reference" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Registrar Pago</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
