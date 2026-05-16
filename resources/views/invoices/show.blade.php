@extends('layouts.app')

@section('title', 'Factura ' . $invoice->invoice_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('invoices.index') }}">Facturas</a></li>
    <li class="breadcrumb-item active">{{ $invoice->invoice_number }}</li>
@endsection

@section('content')
@php
    $statusBadge = ['paid' => 'success', 'issued' => 'primary', 'partial' => 'warning', 'overdue' => 'danger', 'cancelled' => 'secondary', 'draft' => 'secondary'];
    $statusLabel = ['paid' => 'Pagada', 'issued' => 'Emitida', 'partial' => 'Parcial', 'overdue' => 'Vencida', 'cancelled' => 'Cancelada', 'draft' => 'Borrador'];
@endphp

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h5 class="fw-bold mb-1">{{ $invoice->invoice_number ?? 'Sin número' }}</h5>
        <span class="badge bg-{{ $statusBadge[$invoice->status] ?? 'secondary' }}">{{ $statusLabel[$invoice->status] ?? $invoice->status }}</span>
        <span class="badge bg-{{ $invoice->isCredit() ? 'info' : 'secondary' }} ms-1">{{ $invoice->isCredit() ? 'Al Crédito' : 'Al Contado' }}</span>
    </div>
    <div class="d-flex gap-2">
        @if(!$invoice->isCancelled())
            <a href="{{ route('returns.create', $invoice) }}" class="btn btn-outline-warning btn-sm">
                <i class="bi bi-arrow-return-left me-1"></i>Devolución
            </a>
            <form action="{{ route('invoices.cancel', $invoice) }}" method="POST" class="d-inline"
                  onsubmit="return confirm('¿Cancelar esta factura?')">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-x-circle me-1"></i>Cancelar
                </button>
            </form>
        @endif
        @if($invoice->customer?->phone)
        <a href="{{ route('contacts.whatsapp-invoice', $invoice) }}" target="_blank" class="btn btn-success btn-sm">
            <i class="bi bi-whatsapp me-1"></i>Enviar por WhatsApp
        </a>
        @endif
        <a href="{{ route('invoices.ticket', $invoice) }}" target="_blank" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-receipt-cutoff me-1"></i>Ticket Térmico
        </a>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i>Imprimir
        </button>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-8">
        <!-- Invoice Header -->
        <div class="form-card mb-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <p class="text-muted small mb-1">Cliente</p>
                    <p class="fw-semibold mb-0">{{ $invoice->customer?->name ?? 'Consumidor Final' }}</p>
                    @if($invoice->customer)
                        <p class="text-muted small">{{ $invoice->customer->document_number }}</p>
                    @endif
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-1">Fecha Emisión</p>
                    <p class="fw-semibold mb-0">{{ $invoice->issue_date?->format('d/m/Y') ?? '-' }}</p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-1">Vencimiento</p>
                    <p class="fw-semibold mb-0 {{ $invoice->due_date?->isPast() && $invoice->balance > 0 ? 'text-danger' : '' }}">
                        {{ $invoice->due_date?->format('d/m/Y') ?? '-' }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <div class="table-card mb-3">
            <table class="table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th class="text-center">Cant.</th>
                        <th class="text-end">Precio</th>
                        <th class="text-end">Desc.</th>
                        <th class="text-end">IVA</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoice->items as $item)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $item->product_name }}</div>
                            @if($item->product_sku)<small class="text-muted">{{ $item->product_sku }}</small>@endif
                        </td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-end">${{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-end">{{ $item->discount }}%</td>
                        <td class="text-end">{{ $item->tax_rate }}%</td>
                        <td class="text-end fw-semibold">${{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <td colspan="5" class="text-end text-muted">Subtotal</td>
                        <td class="text-end">${{ number_format($invoice->subtotal, 2) }}</td>
                    </tr>
                    @if($invoice->discount_amount > 0)
                    <tr class="table-light">
                        <td colspan="5" class="text-end text-muted">Descuento</td>
                        <td class="text-end text-danger">-${{ number_format($invoice->discount_amount, 2) }}</td>
                    </tr>
                    @endif
                    <tr class="table-light">
                        <td colspan="5" class="text-end text-muted">Impuestos</td>
                        <td class="text-end">${{ number_format($invoice->tax_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-end fw-bold fs-5">TOTAL</td>
                        <td class="text-end fw-bold fs-5 text-primary">${{ number_format($invoice->total, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Returns -->
        @if($invoice->returns->count() > 0)
        <div class="form-card">
            <h6 class="fw-semibold mb-3"><i class="bi bi-arrow-return-left me-2 text-warning"></i>Devoluciones</h6>
            @foreach($invoice->returns as $return)
            <div class="d-flex justify-content-between align-items-center p-2 border rounded mb-2">
                <div>
                    <a href="{{ route('returns.show', $return) }}" class="fw-semibold">{{ $return->return_number }}</a>
                    <span class="badge bg-{{ $return->status === 'approved' ? 'success' : ($return->status === 'rejected' ? 'danger' : 'warning') }} ms-2">{{ $return->status }}</span>
                </div>
                <span class="fw-semibold text-warning">${{ number_format($return->total, 2) }}</span>
            </div>
            @endforeach
        </div>
        @endif
    </div>

    <div class="col-md-4">
        <!-- Balance Summary -->
        <div class="form-card mb-3">
            <h6 class="fw-semibold mb-3">Resumen de Pago</h6>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Total</span>
                <span class="fw-semibold">${{ number_format($invoice->total, 2) }}</span>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">Pagado</span>
                <span class="fw-semibold text-success">${{ number_format($invoice->paid_amount, 2) }}</span>
            </div>
            <hr>
            <div class="d-flex justify-content-between">
                <span class="fw-bold">Saldo</span>
                <span class="fw-bold {{ $invoice->balance > 0 ? 'text-danger' : 'text-success' }}">${{ number_format($invoice->balance, 2) }}</span>
            </div>

            @if($invoice->balance > 0 && !$invoice->isCancelled())
            <button class="btn btn-success w-100 mt-3" data-bs-toggle="modal" data-bs-target="#paymentModal">
                <i class="bi bi-cash me-1"></i>Registrar Pago
            </button>
            @endif
        </div>

        <!-- Payments -->
        @if($invoice->payments->count() > 0)
        <div class="form-card">
            <h6 class="fw-semibold mb-3">Pagos Registrados</h6>
            @foreach($invoice->payments as $payment)
            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2 last:border-0">
                <div>
                    <div class="fw-semibold small">${{ number_format($payment->amount, 2) }}</div>
                    <div class="text-muted" style="font-size:0.75rem">{{ $payment->payment_date->format('d/m/Y') }} · {{ ucfirst($payment->method) }}</div>
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>

<!-- Payment Modal -->
@if($invoice->balance > 0 && !$invoice->isCancelled())
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Registrar Pago</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('invoices.payment', $invoice) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Monto <span class="text-muted small">(Saldo: ${{ number_format($invoice->balance, 2) }})</span></label>
                        <input type="number" name="amount" class="form-control" step="0.01" min="0.01" max="{{ $invoice->balance }}" value="{{ $invoice->balance }}" required>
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
                        <label class="form-label">Referencia (opcional)</label>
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
