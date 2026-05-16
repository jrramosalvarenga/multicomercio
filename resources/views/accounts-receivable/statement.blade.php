@extends('layouts.app')
@section('title', 'Estado de Cuenta - ' . $customer->name)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customers.index') }}">Clientes</a></li>
    <li class="breadcrumb-item"><a href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a></li>
    <li class="breadcrumb-item active">Estado de Cuenta</li>
@endsection
@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h5 class="fw-bold mb-1">Estado de Cuenta</h5>
        <p class="text-muted mb-0">{{ $customer->name }} · {{ now()->format('d/m/Y') }}</p>
    </div>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Imprimir</button>
</div>

<div class="table-card">
    <table class="table">
        <thead>
            <tr>
                <th>Factura</th>
                <th>Emisión</th>
                <th>Vencimiento</th>
                <th class="text-end">Total</th>
                <th class="text-end">Pagado</th>
                <th class="text-end">Saldo</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse($receivables as $ar)
            @php $sb = ['pending'=>'warning','partial'=>'info','paid'=>'success','overdue'=>'danger']; @endphp
            <tr>
                <td><a href="{{ route('invoices.show', $ar->invoice) }}">{{ $ar->invoice->invoice_number }}</a></td>
                <td>{{ $ar->invoice->issue_date?->format('d/m/Y') }}</td>
                <td class="{{ $ar->due_date->isPast() && $ar->status !== 'paid' ? 'text-danger' : '' }}">{{ $ar->due_date->format('d/m/Y') }}</td>
                <td class="text-end">${{ number_format($ar->total_amount, 2) }}</td>
                <td class="text-end text-success">${{ number_format($ar->paid_amount, 2) }}</td>
                <td class="text-end fw-bold {{ $ar->balance > 0 ? 'text-danger' : 'text-success' }}">${{ number_format($ar->balance, 2) }}</td>
                <td><span class="badge bg-{{ $sb[$ar->status] ?? 'secondary' }}">{{ ucfirst($ar->status) }}</span></td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Sin cuentas por cobrar</td></tr>
            @endforelse
        </tbody>
        <tfoot class="table-light fw-bold">
            <tr>
                <td colspan="3">TOTALES</td>
                <td class="text-end">${{ number_format($receivables->sum('total_amount'), 2) }}</td>
                <td class="text-end text-success">${{ number_format($receivables->sum('paid_amount'), 2) }}</td>
                <td class="text-end text-danger">${{ number_format($receivables->sum('balance'), 2) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>
@endsection
