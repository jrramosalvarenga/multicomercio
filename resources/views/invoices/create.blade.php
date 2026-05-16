@extends('layouts.app')

@section('title', 'Nueva Factura')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('invoices.index') }}">Facturas</a></li>
    <li class="breadcrumb-item active">Nueva Factura</li>
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">Nueva Factura</h5>
</div>

<form action="{{ route('invoices.store') }}" method="POST" id="invoiceForm">
    @csrf
    <div class="row g-3">
        <div class="col-md-8">
            <!-- Items -->
            <div class="form-card mb-3">
                <h6 class="fw-semibold mb-3">Productos</h6>

                <!-- Product search -->
                <div class="input-group mb-3">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <select id="productSearch" class="form-select select2" placeholder="Buscar y agregar productos...">
                        <option></option>
                        @foreach($products as $p)
                        <option value="{{ $p->id }}" data-price="{{ $p->final_price }}" data-tax="{{ $p->tax_rate }}" data-name="{{ $p->name }}" data-sku="{{ $p->sku }}">
                            {{ $p->name }} - SKU: {{ $p->sku ?? 'N/A' }} - ${{ number_format($p->final_price, 2) }}
                        </option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-primary" onclick="addSelectedProduct()">
                        <i class="bi bi-plus-lg"></i> Agregar
                    </button>
                </div>

                <!-- Items table -->
                <div class="table-responsive">
                    <table class="table" id="itemsTable">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th class="text-center" style="width:100px">Cantidad</th>
                                <th class="text-end" style="width:130px">Precio</th>
                                <th class="text-center" style="width:80px">Desc.%</th>
                                <th class="text-end" style="width:110px">Subtotal</th>
                                <th style="width:40px"></th>
                            </tr>
                        </thead>
                        <tbody id="itemsBody">
                            <tr id="emptyRow">
                                <td colspan="6" class="text-center text-muted py-4">Agrega productos usando el buscador</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="table-light">
                                <td colspan="4" class="text-end fw-semibold">Subtotal</td>
                                <td class="text-end" id="footSubtotal">$0.00</td>
                                <td></td>
                            </tr>
                            <tr class="table-light">
                                <td colspan="4" class="text-end fw-semibold">Impuestos</td>
                                <td class="text-end" id="footTax">$0.00</td>
                                <td></td>
                            </tr>
                            <tr>
                                <td colspan="4" class="text-end fw-bold fs-5">TOTAL</td>
                                <td class="text-end fw-bold fs-5 text-primary" id="footTotal">$0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-card">
                <h6 class="fw-semibold mb-3">Información de Factura</h6>

                {{-- Tipo de venta: botones visuales --}}
                <div class="mb-3">
                    <label class="form-label">Tipo de Venta *</label>
                    <div class="d-flex gap-2">
                        <input type="radio" class="btn-check" name="type" id="typeCash" value="cash" checked onchange="toggleCredit()">
                        <label class="btn btn-outline-secondary flex-fill" for="typeCash">
                            <i class="bi bi-cash me-1"></i>Al Contado
                        </label>

                        <input type="radio" class="btn-check" name="type" id="typeCredit" value="credit" onchange="toggleCredit()">
                        <label class="btn btn-outline-info flex-fill" for="typeCredit">
                            <i class="bi bi-calendar-check me-1"></i>Al Crédito
                        </label>
                    </div>
                </div>

                {{-- Alerta visible cuando es crédito --}}
                <div id="creditAlert" class="alert alert-info py-2 small d-none">
                    <i class="bi bi-info-circle me-1"></i>
                    Factura al crédito: se registrará automáticamente en <strong>Cuentas por Cobrar</strong>.
                </div>

                <div class="mb-3">
                    <label class="form-label">Cliente</label>
                    <select name="customer_id" id="customerSelect" class="form-select select2">
                        <option value="">Consumidor Final</option>
                        @foreach($customers as $c)
                        <option value="{{ $c->id }}"
                                data-credit-limit="{{ $c->credit_limit }}"
                                data-payment-type="{{ $c->payment_type }}">
                            {{ $c->name }}
                            @if($c->document_number) — {{ $c->document_number }}@endif
                        </option>
                        @endforeach
                    </select>
                    {{-- Aviso de límite de crédito --}}
                    <div id="creditLimitInfo" class="text-muted small mt-1 d-none">
                        <i class="bi bi-credit-card me-1"></i>Límite de crédito: <strong id="creditLimitAmount"></strong>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Fecha de Emisión *</label>
                    <input type="date" name="issue_date" class="form-control"
                           value="{{ now()->toDateString() }}" required>
                </div>

                {{-- Fecha de vencimiento (solo crédito) --}}
                <div class="mb-3 d-none" id="dueDateGroup">
                    <label class="form-label fw-semibold text-info">
                        <i class="bi bi-calendar-x me-1"></i>Fecha de Vencimiento *
                    </label>
                    <input type="date" name="due_date" id="dueDate" class="form-control border-info"
                           min="{{ now()->addDay()->toDateString() }}">
                    <div class="text-muted small mt-1">Plazo para pagar la factura al crédito</div>
                </div>

                {{-- Sección de pago (solo contado) --}}
                <div id="paymentSection">
                    <hr class="my-3">
                    <p class="text-muted small fw-semibold mb-2">PAGO AL CONTADO</p>
                    <div class="mb-3">
                        <label class="form-label">Método de Pago</label>
                        <select name="payment_method" class="form-select">
                            <option value="cash">💵 Efectivo</option>
                            <option value="card">💳 Tarjeta</option>
                            <option value="transfer">🏦 Transferencia</option>
                            <option value="check">📝 Cheque</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Monto Recibido</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" name="payment_amount" id="paymentAmount"
                                   class="form-control" step="0.01" min="0" placeholder="0.00">
                        </div>
                        <div id="changeDisplay" class="text-success small mt-1 d-none">
                            Cambio: <strong id="changeAmount"></strong>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Notas</label>
                    <textarea name="notes" class="form-control" rows="2"
                              placeholder="Observaciones opcionales..."></textarea>
                </div>

                {{-- Totales visibles en la barra lateral --}}
                <div class="border rounded p-3 bg-light mb-3" id="sidebarTotals">
                    <div class="d-flex justify-content-between text-muted small mb-1">
                        <span>Subtotal</span><span id="sSubtotal">$0.00</span>
                    </div>
                    <div class="d-flex justify-content-between text-muted small mb-1">
                        <span>Impuestos</span><span id="sTax">$0.00</span>
                    </div>
                    <div class="d-flex justify-content-between fw-bold">
                        <span>TOTAL</span>
                        <span class="text-primary" id="sTotal">$0.00</span>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg" onclick="return validateForm()">
                        <i class="bi bi-receipt me-2"></i>Emitir Factura
                    </button>
                    <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
let itemIndex = 0;
const items = [];

function addSelectedProduct() {
    const sel = document.getElementById('productSearch');
    const opt = sel.options[sel.selectedIndex];
    if (!opt.value) return;

    const productId = opt.value;
    const name = opt.dataset.name;
    const price = parseFloat(opt.dataset.price);
    const tax = parseFloat(opt.dataset.tax);
    const sku = opt.dataset.sku;

    addItem(productId, name, price, tax, sku);
    $(sel).val(null).trigger('change');
}

function calcRow(idx) {
    const qty   = parseFloat(document.querySelector(`input[name="items[${idx}][quantity]"]`)?.value)   || 0;
    const price = parseFloat(document.querySelector(`input[name="items[${idx}][unit_price]"]`)?.value) || 0;
    const disc  = parseFloat(document.querySelector(`input[name="items[${idx}][discount]"]`)?.value)   || 0;
    const txRate = rowTaxRates[idx] || 0;
    const base   = qty * price * (1 - disc / 100);
    const total  = base * (1 + txRate / 100);
    const cell   = document.getElementById(`row-subtotal-${idx}`);
    if (cell) cell.textContent = '$' + total.toFixed(2);
    calcTotals();
}

// Almacena tax_rate por rowId para cálculo correcto
const rowTaxRates = {};

function calcTotals() {
    let subtotal = 0, tax = 0;

    document.querySelectorAll('#itemsBody tr[id^="item-row"]').forEach(row => {
        const rowId = row.id.replace('item-row-', '');
        const qty   = parseFloat(row.querySelector(`input[name="items[${rowId}][quantity]"]`)?.value)   || 0;
        const price = parseFloat(row.querySelector(`input[name="items[${rowId}][unit_price]"]`)?.value) || 0;
        const disc  = parseFloat(row.querySelector(`input[name="items[${rowId}][discount]"]`)?.value)   || 0;
        const txRate = rowTaxRates[rowId] || 0;

        const base    = qty * price * (1 - disc / 100);
        const lineTax = base * (txRate / 100);
        subtotal += base;
        tax      += lineTax;
    });

    const total = subtotal + tax;

    // Tabla
    document.getElementById('footSubtotal').textContent = '$' + subtotal.toFixed(2);
    document.getElementById('footTax').textContent       = '$' + tax.toFixed(2);
    document.getElementById('footTotal').textContent     = '$' + total.toFixed(2);

    // Sidebar
    document.getElementById('sSubtotal').textContent = '$' + subtotal.toFixed(2);
    document.getElementById('sTax').textContent       = '$' + tax.toFixed(2);
    document.getElementById('sTotal').textContent     = '$' + total.toFixed(2);

    // Cambio (solo contado)
    calcChange(total);
}

function calcChange(total) {
    const paid = parseFloat(document.getElementById('paymentAmount')?.value) || 0;
    const change = paid - total;
    const disp   = document.getElementById('changeDisplay');
    const amt    = document.getElementById('changeAmount');
    if (disp && amt) {
        if (paid > 0 && change >= 0) {
            disp.classList.remove('d-none');
            amt.textContent = '$' + change.toFixed(2);
        } else {
            disp.classList.add('d-none');
        }
    }
}

function removeRow(idx) {
    const row = document.getElementById(`item-row-${idx}`);
    if (row) row.remove();
    delete rowTaxRates[idx];

    if (!document.querySelector('#itemsBody tr[id^="item-row"]')) {
        const body = document.getElementById('itemsBody');
        body.innerHTML = '<tr id="emptyRow"><td colspan="6" class="text-center text-muted py-4">Agrega productos usando el buscador</td></tr>';
    }
    calcTotals();
}

function addItem(productId, name, price, tax, sku) {
    const idx = itemIndex++;
    rowTaxRates[idx] = tax;   // guardar tax rate
    const body  = document.getElementById('itemsBody');
    const empty = document.getElementById('emptyRow');
    if (empty) empty.remove();

    const row = document.createElement('tr');
    row.id = `item-row-${idx}`;
    row.innerHTML = `
        <td>
            <input type="hidden" name="items[${idx}][product_id]" value="${productId}">
            <div class="fw-semibold">${name}</div>
            ${sku ? `<small class="text-muted">${sku}</small>` : ''}
            <small class="text-muted">IVA: ${tax}%</small>
        </td>
        <td>
            <input type="number" name="items[${idx}][quantity]" class="form-control form-control-sm text-center"
                   value="1" min="0.001" step="0.001" oninput="calcRow(${idx})" style="width:80px">
        </td>
        <td>
            <input type="number" name="items[${idx}][unit_price]" class="form-control form-control-sm text-end"
                   value="${price.toFixed(2)}" min="0" step="0.01" oninput="calcRow(${idx})" style="width:110px">
        </td>
        <td>
            <input type="number" name="items[${idx}][discount]" class="form-control form-control-sm text-center"
                   value="0" min="0" max="100" oninput="calcRow(${idx})" style="width:70px">
        </td>
        <td class="text-end fw-semibold" id="row-subtotal-${idx}">$${price.toFixed(2)}</td>
        <td>
            <button type="button" class="btn btn-sm btn-outline-danger px-1" onclick="removeRow(${idx})">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    `;
    body.appendChild(row);
    calcTotals();
}

function toggleCredit() {
    const isCredit = document.getElementById('typeCredit').checked;
    document.getElementById('dueDateGroup').classList.toggle('d-none', !isCredit);
    document.getElementById('paymentSection').classList.toggle('d-none', isCredit);
    document.getElementById('creditAlert').classList.toggle('d-none', !isCredit);

    if (isCredit) {
        document.getElementById('dueDate').required = true;
        // Cliente requerido para crédito
        const cSelect = document.getElementById('customerSelect');
        if (!cSelect.value) {
            document.querySelector('[for="typeCash"]').click();
            alert('Para facturar al crédito primero selecciona un cliente.');
        }
    } else {
        document.getElementById('dueDate').required = false;
    }
}

function validateForm() {
    if (!document.querySelector('#itemsBody tr[id^="item-row"]')) {
        alert('Debes agregar al menos un producto.');
        return false;
    }
    const isCredit = document.getElementById('typeCredit').checked;
    if (isCredit && !document.getElementById('customerSelect').value) {
        alert('Las facturas al crédito requieren un cliente seleccionado.');
        return false;
    }
    if (isCredit && !document.getElementById('dueDate').value) {
        alert('Debes ingresar la fecha de vencimiento para crédito.');
        return false;
    }
    return true;
}

$(document).ready(function() {
    $('#productSearch').select2({ theme: 'bootstrap-5', placeholder: 'Buscar producto...', width: '100%' });
    $('#customerSelect').select2({ theme: 'bootstrap-5', placeholder: 'Seleccionar cliente...', width: '100%' });

    // Mostrar límite de crédito al seleccionar cliente
    $('#customerSelect').on('change', function() {
        const opt = this.options[this.selectedIndex];
        const info  = document.getElementById('creditLimitInfo');
        const limit = document.getElementById('creditLimitAmount');
        if (opt.value && opt.dataset.creditLimit !== undefined) {
            info.classList.remove('d-none');
            limit.textContent = '$' + parseFloat(opt.dataset.creditLimit || 0).toFixed(2);
        } else {
            info.classList.add('d-none');
        }
    });

    // Recalcular cambio al escribir monto recibido
    document.getElementById('paymentAmount')?.addEventListener('input', function() {
        const total = parseFloat(document.getElementById('sTotal').textContent.replace('$','')) || 0;
        calcChange(total);
    });
});
</script>
@endpush
