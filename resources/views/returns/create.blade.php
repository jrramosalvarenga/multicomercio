@extends('layouts.app')
@section('title', 'Crear Devolución')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('returns.index') }}">Devoluciones</a></li>
    <li class="breadcrumb-item active">Nueva Devolución</li>
@endsection
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <h5 class="fw-bold mb-1">Crear Devolución</h5>
        <p class="text-muted mb-4">Factura: <strong>{{ $invoice->invoice_number }}</strong> · {{ $invoice->customer?->name ?? 'Consumidor Final' }}</p>

        <form action="{{ route('returns.store', $invoice) }}" method="POST" class="form-card">
            @csrf
            <div class="mb-3">
                <label class="form-label">Motivo General *</label>
                <textarea name="reason" class="form-control" rows="2" required placeholder="Ej: Producto defectuoso, equivocación en pedido..."></textarea>
            </div>
            <div class="mb-4">
                <label class="form-label">Método de Reembolso</label>
                <select name="refund_method" class="form-select">
                    <option value="cash">Efectivo</option>
                    <option value="credit_note">Nota de Crédito</option>
                    <option value="exchange">Cambio por otro producto</option>
                </select>
            </div>

            <h6 class="fw-semibold mb-3">Selecciona los productos a devolver</h6>
            @foreach($invoice->items as $idx => $item)
            <div class="border rounded p-3 mb-3">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="item{{ $item->id }}" onchange="toggleItem({{ $item->id }})">
                    <label class="form-check-label fw-semibold" for="item{{ $item->id }}">
                        {{ $item->product_name }} · Cant: {{ $item->quantity }} · ${{ number_format($item->unit_price, 2) }}/u
                    </label>
                </div>
                <div id="itemFields{{ $item->id }}" style="display:none">
                    <input type="hidden" name="items[{{ $idx }}][invoice_item_id]" value="{{ $item->id }}">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small">Cantidad a devolver</label>
                            <input type="number" name="items[{{ $idx }}][quantity]" class="form-control form-control-sm"
                                   value="{{ $item->quantity }}" min="0.001" max="{{ $item->quantity }}" step="0.001">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small">Motivo específico</label>
                            <input type="text" name="items[{{ $idx }}][reason]" class="form-control form-control-sm" placeholder="Motivo de esta devolución...">
                        </div>
                    </div>
                </div>
            </div>
            @endforeach

            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-outline-secondary">Cancelar</a>
                <button type="submit" class="btn btn-warning"><i class="bi bi-arrow-return-left me-1"></i>Crear Devolución</button>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
function toggleItem(id) {
    const checked = document.getElementById('item' + id).checked;
    document.getElementById('itemFields' + id).style.display = checked ? '' : 'none';
}
</script>
@endpush
