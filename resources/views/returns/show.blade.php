@extends('layouts.app')
@section('title', 'Devolución ' . $return->return_number)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('returns.index') }}">Devoluciones</a></li>
    <li class="breadcrumb-item active">{{ $return->return_number }}</li>
@endsection
@section('content')
@php $sb = ['pending'=>'warning','approved'=>'success','rejected'=>'danger']; @endphp
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h5 class="fw-bold mb-1">{{ $return->return_number }}</h5>
        <span class="badge bg-{{ $sb[$return->status] ?? 'secondary' }}">{{ ucfirst($return->status) }}</span>
    </div>
    @if($return->status === 'pending')
    <div class="d-flex gap-2">
        <form action="{{ route('returns.approve', $return) }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-circle me-1"></i>Aprobar</button>
        </form>
        <form action="{{ route('returns.reject', $return) }}" method="POST" onsubmit="return confirm('¿Rechazar esta devolución?')">
            @csrf
            <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-x-circle me-1"></i>Rechazar</button>
        </form>
    </div>
    @endif
</div>

<div class="row g-3">
    <div class="col-md-4">
        <div class="form-card">
            <h6 class="fw-semibold mb-3">Información</h6>
            <div class="mb-2"><span class="text-muted small">Factura Original</span><div><a href="{{ route('invoices.show', $return->invoice) }}">{{ $return->invoice->invoice_number }}</a></div></div>
            <div class="mb-2"><span class="text-muted small">Cliente</span><div class="fw-semibold">{{ $return->invoice->customer?->name ?? 'Consumidor Final' }}</div></div>
            <div class="mb-2"><span class="text-muted small">Motivo</span><div>{{ $return->reason }}</div></div>
            <div class="mb-2"><span class="text-muted small">Método de Reembolso</span><div class="fw-semibold">{{ ['cash'=>'Efectivo','credit_note'=>'Nota de Crédito','exchange'=>'Cambio'][$return->refund_method] }}</div></div>
            <div class="mb-2"><span class="text-muted small">Total Devolución</span><div class="fw-bold text-warning">${{ number_format($return->total, 2) }}</div></div>
            <div><span class="text-muted small">Fecha</span><div>{{ $return->created_at->format('d/m/Y H:i') }}</div></div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="table-card">
            <div class="p-3 border-bottom"><h6 class="fw-semibold mb-0">Productos Devueltos</h6></div>
            <table class="table">
                <thead><tr><th>Producto</th><th class="text-center">Cantidad</th><th class="text-end">Precio</th><th class="text-end">Subtotal</th><th>Motivo</th></tr></thead>
                <tbody>
                    @foreach($return->items as $item)
                    <tr>
                        <td class="fw-semibold">{{ $item->product_name }}</td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-end">${{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-end fw-semibold">${{ number_format($item->subtotal, 2) }}</td>
                        <td class="text-muted small">{{ $item->reason ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="table-light fw-bold">
                        <td colspan="3" class="text-end">Total</td>
                        <td class="text-end text-warning">${{ number_format($return->total, 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
