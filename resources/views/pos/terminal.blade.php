@extends('layouts.app')

@section('title', 'Terminal POS')

@push('styles')
<style>
    .pos-layout { display: grid; grid-template-columns: 1fr 380px; gap: 1rem; height: calc(100vh - 130px); }
    .pos-left { display: flex; flex-direction: column; gap: 0.75rem; overflow: hidden; }
    .pos-right { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; display: flex; flex-direction: column; }

    .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 0.75rem; overflow-y: auto; padding: 0.5rem; }
    .product-card {
        cursor: pointer; border: 2px solid #e2e8f0; border-radius: 10px;
        padding: 0.75rem; text-align: center; transition: all 0.2s; background: #fff;
    }
    .product-card:hover { border-color: #2563eb; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(37,99,235,0.15); }
    .product-card .product-img { width: 60px; height: 60px; border-radius: 8px; object-fit: cover; margin: 0 auto 0.5rem; display: block; background: #f1f5f9; }
    .product-card .product-price { color: #2563eb; font-weight: 700; font-size: 0.9rem; }
    .product-card .product-name { font-size: 0.75rem; color: #374151; line-height: 1.3; }
    .product-card .stock-badge { font-size: 0.65rem; }

    .cart-items { flex: 1; overflow-y: auto; padding: 0.5rem; }
    .cart-item { display: grid; grid-template-columns: 1fr auto auto auto; gap: 0.5rem; align-items: center; padding: 0.5rem; border-radius: 8px; border: 1px solid #f1f5f9; margin-bottom: 0.375rem; }
    .cart-item:hover { background: #f8fafc; }

    .step-indicator { display: flex; gap: 0.5rem; background: #f8fafc; border-radius: 10px; padding: 0.75rem 1rem; }
    .step { display: flex; align-items: center; gap: 0.375rem; font-size: 0.8rem; color: #94a3b8; flex: 1; }
    .step.active { color: #2563eb; font-weight: 600; }
    .step.done { color: #16a34a; }
    .step-num { width: 22px; height: 22px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: 700; }
    .step.active .step-num { background: #2563eb; color: #fff; }
    .step.done .step-num { background: #16a34a; color: #fff; }

    .pos-section { display: none; }
    .pos-section.active { display: flex; flex-direction: column; flex: 1; overflow: hidden; }

    .numpad { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.375rem; }
    .numpad button { padding: 0.75rem; font-size: 1.1rem; font-weight: 600; border-radius: 8px; }
</style>
@endpush

@section('content')
<div class="pos-layout">
    <!-- LEFT: Products -->
    <div class="pos-left">
        <!-- Search -->
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" id="productSearch" class="form-control" placeholder="Buscar producto por nombre, SKU o código de barras...">
        </div>

        <!-- Category filters -->
        <div class="d-flex gap-2 overflow-x-auto pb-1">
            <button class="btn btn-sm btn-primary category-filter flex-shrink-0" data-category="">Todos</button>
            @foreach($products->groupBy('category.name') as $cat => $prods)
                <button class="btn btn-sm btn-outline-secondary category-filter flex-shrink-0" data-category="{{ $cat }}">
                    {{ $cat ?: 'Sin categoría' }}
                </button>
            @endforeach
        </div>

        <!-- Products Grid -->
        <div class="product-grid" id="productGrid">
            @foreach($products as $product)
            <div class="product-card" data-id="{{ $product->id }}" data-name="{{ $product->name }}"
                 data-price="{{ $product->final_price }}" data-tax="{{ $product->tax_rate }}"
                 data-stock="{{ $product->stock }}" data-track="{{ $product->track_inventory ? 1 : 0 }}"
                 data-category="{{ $product->category?->name }}" data-sku="{{ $product->sku }}"
                 onclick="addToCart(this)">
                @if($product->primaryImage)
                    <img src="{{ asset('storage/' . $product->primaryImage->path) }}" class="product-img" alt="{{ $product->name }}">
                @else
                    <div class="product-img d-flex align-items-center justify-content-center text-muted">
                        <i class="bi bi-box" style="font-size:1.5rem"></i>
                    </div>
                @endif
                <div class="product-name">{{ Str::limit($product->name, 40) }}</div>
                <div class="product-price">${{ number_format($product->final_price, 2) }}</div>
                @if($product->track_inventory)
                    <span class="badge bg-{{ $product->stock > $product->min_stock ? 'success' : ($product->stock > 0 ? 'warning' : 'danger') }} stock-badge">
                        Stock: {{ $product->stock }}
                    </span>
                @endif
            </div>
            @endforeach
        </div>
    </div>

    <!-- RIGHT: Cart & Checkout -->
    <div class="pos-right">
        <!-- Step Indicator -->
        <div class="p-3 border-bottom">
            <div class="step-indicator">
                <div class="step active" id="step1-indicator">
                    <div class="step-num">1</div>
                    <span>Productos</span>
                </div>
                <div class="step" id="step2-indicator">
                    <div class="step-num">2</div>
                    <span>Cliente</span>
                </div>
                <div class="step" id="step3-indicator">
                    <div class="step-num">3</div>
                    <span>Pago</span>
                </div>
            </div>
        </div>

        <!-- Step 1: Cart -->
        <div class="pos-section active" id="step1">
            <div class="cart-items" id="cartItems">
                <div class="text-center text-muted py-4">
                    <i class="bi bi-cart" style="font-size:2rem"></i>
                    <p class="mt-2 small">Selecciona productos del catálogo</p>
                </div>
            </div>

            <div class="border-top p-3">
                <div class="d-flex justify-content-between text-muted small mb-1">
                    <span>Subtotal</span>
                    <span id="subtotalDisplay">$0.00</span>
                </div>
                <div class="d-flex justify-content-between text-muted small mb-1">
                    <span>Impuestos</span>
                    <span id="taxDisplay">$0.00</span>
                </div>
                <div class="d-flex justify-content-between fw-bold fs-5 mt-2">
                    <span>TOTAL</span>
                    <span id="totalDisplay" class="text-primary">$0.00</span>
                </div>
                <button class="btn btn-primary w-100 mt-3" onclick="goToStep(2)" id="btn-to-step2" disabled>
                    Seleccionar Cliente <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
        </div>

        <!-- Step 2: Customer -->
        <div class="pos-section" id="step2">
            <div class="p-3 flex-1">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Cliente</label>
                    <select id="customerSelect" class="form-select select2">
                        <option value="">Consumidor Final</option>
                        @foreach($customers as $customer)
                        <option value="{{ $customer->id }}"
                                data-payment="{{ $customer->payment_type }}"
                                data-credit="{{ $customer->credit_limit }}">
                            {{ $customer->name }} - {{ $customer->document_number }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Tipo de Venta</label>
                    <div class="d-flex gap-2">
                        <div class="form-check form-check-inline flex-fill">
                            <input class="form-check-input" type="radio" name="saleType" id="typeCash" value="cash" checked>
                            <label class="form-check-label" for="typeCash">
                                <i class="bi bi-cash me-1"></i>Al Contado
                            </label>
                        </div>
                        <div class="form-check form-check-inline flex-fill">
                            <input class="form-check-input" type="radio" name="saleType" id="typeCredit" value="credit">
                            <label class="form-check-label" for="typeCredit">
                                <i class="bi bi-calendar-check me-1"></i>Al Crédito
                            </label>
                        </div>
                    </div>
                </div>

                <div id="dueDateGroup" class="mb-3 d-none">
                    <label class="form-label fw-semibold">Fecha de Vencimiento</label>
                    <input type="date" id="dueDate" class="form-control" min="{{ now()->addDay()->toDateString() }}">
                </div>
            </div>

            <div class="border-top p-3">
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-secondary flex-fill" onclick="goToStep(1)">
                        <i class="bi bi-arrow-left me-1"></i>Atrás
                    </button>
                    <button class="btn btn-primary flex-fill" onclick="goToStep(3)">
                        Pagar <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Step 3: Payment -->
        <div class="pos-section" id="step3">
            <div class="p-3 flex-1 overflow-y-auto">
                <div class="text-center mb-3">
                    <div class="text-muted small">Total a Pagar</div>
                    <div class="fs-2 fw-bold text-primary" id="payTotal">$0.00</div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Método de Pago</label>
                    <div class="d-flex gap-1 flex-wrap" id="paymentMethods">
                        <button class="btn btn-outline-primary pay-method active" data-method="cash">
                            <i class="bi bi-cash"></i> Efectivo
                        </button>
                        <button class="btn btn-outline-primary pay-method" data-method="card">
                            <i class="bi bi-credit-card"></i> Tarjeta
                        </button>
                        <button class="btn btn-outline-primary pay-method" data-method="transfer">
                            <i class="bi bi-bank"></i> Transferencia
                        </button>
                    </div>
                </div>

                <div class="mb-3" id="cashPaidGroup">
                    <label class="form-label fw-semibold">Monto Recibido</label>
                    <div class="input-group input-group-lg">
                        <span class="input-group-text fw-bold">$</span>
                        <input type="number" id="paidAmount" class="form-control fw-bold" step="0.01" min="0" placeholder="0.00" oninput="calcChange()">
                    </div>
                    <div class="numpad mt-2">
                        @foreach(['1','2','3','4','5','6','7','8','9','00','0','⌫'] as $key)
                        <button class="btn btn-outline-secondary numpad-btn" data-key="{{ $key }}">{{ $key }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="alert alert-success" id="changeDisplay" style="display:none;">
                    <div class="fw-semibold">Cambio: <span id="changeAmount">$0.00</span></div>
                </div>

                <!-- Cart Summary -->
                <div class="border rounded p-2">
                    <div class="text-muted small fw-semibold mb-2">Resumen del Pedido</div>
                    <div id="orderSummary" class="small"></div>
                    <hr class="my-1">
                    <div class="d-flex justify-content-between fw-bold">
                        <span>Total</span>
                        <span class="text-primary" id="orderTotal">$0.00</span>
                    </div>
                </div>
            </div>

            <div class="border-top p-3">
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-secondary" onclick="goToStep(2)">
                        <i class="bi bi-arrow-left"></i>
                    </button>
                    <button class="btn btn-success flex-fill btn-lg fw-bold" onclick="processSale()" id="btnProcessSale">
                        <i class="bi bi-check-circle me-2"></i>CONFIRMAR VENTA
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div class="modal fade" id="receiptModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-receipt me-2"></i>Venta Completada</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div class="text-success fs-1 mb-2"><i class="bi bi-check-circle-fill"></i></div>
                <h5 id="receiptNumber">FAC-000001</h5>
                <div class="text-muted small" id="receiptTotal"></div>
                <div class="alert alert-success mt-2" id="receiptChange" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <a id="ticketLink" href="#" target="_blank" class="btn btn-outline-dark">
                    <i class="bi bi-receipt-cutoff me-1"></i>Ticket Térmico
                </a>
                <button class="btn btn-primary" onclick="newSale()">Nueva Venta</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let cart = [];
let sessionId = {{ $session->id }};
let currentStep = 1;

function addToCart(el) {
    const id = parseInt(el.dataset.id);
    const existing = cart.find(i => i.product_id == id);

    if (existing) {
        if (el.dataset.track == '1' && existing.quantity >= parseFloat(el.dataset.stock)) {
            alert('No hay suficiente stock disponible.');
            return;
        }
        existing.quantity += 1;
    } else {
        cart.push({
            product_id: id,
            name: el.dataset.name,
            price: parseFloat(el.dataset.price),
            tax: parseFloat(el.dataset.tax),
            quantity: 1,
            discount: 0,
            stock: parseFloat(el.dataset.stock),
            track: el.dataset.track == '1',
        });
    }

    renderCart();
}

function renderCart() {
    const container = document.getElementById('cartItems');

    if (cart.length === 0) {
        container.innerHTML = `
            <div class="text-center text-muted py-4">
                <i class="bi bi-cart" style="font-size:2rem"></i>
                <p class="mt-2 small">Selecciona productos del catálogo</p>
            </div>`;
        document.getElementById('btn-to-step2').disabled = true;
        updateTotals();
        return;
    }

    container.innerHTML = cart.map((item, idx) => `
        <div class="cart-item">
            <div>
                <div class="fw-semibold" style="font-size:0.82rem">${item.name}</div>
                <div class="text-muted" style="font-size:0.75rem">$${item.price.toFixed(2)} c/u</div>
            </div>
            <div class="d-flex align-items-center gap-1">
                <button class="btn btn-sm btn-outline-secondary px-1 py-0" onclick="changeQty(${idx}, -1)">-</button>
                <span class="fw-bold px-1">${item.quantity}</span>
                <button class="btn btn-sm btn-outline-secondary px-1 py-0" onclick="changeQty(${idx}, 1)">+</button>
            </div>
            <div class="fw-bold text-primary" style="font-size:0.85rem">$${(item.price * item.quantity).toFixed(2)}</div>
            <button class="btn btn-sm btn-outline-danger px-1 py-0" onclick="removeItem(${idx})">
                <i class="bi bi-x"></i>
            </button>
        </div>
    `).join('');

    document.getElementById('btn-to-step2').disabled = false;
    updateTotals();
}

function changeQty(idx, delta) {
    cart[idx].quantity = Math.max(1, cart[idx].quantity + delta);
    if (cart[idx].track && cart[idx].quantity > cart[idx].stock) {
        cart[idx].quantity = cart[idx].stock;
        alert('Sin stock suficiente.');
    }
    renderCart();
}

function removeItem(idx) {
    cart.splice(idx, 1);
    renderCart();
}

function updateTotals() {
    let subtotal = 0, tax = 0;
    cart.forEach(i => {
        const base = i.price * i.quantity;
        subtotal += base;
        tax += base * (i.tax / 100);
    });
    const total = subtotal + tax;

    document.getElementById('subtotalDisplay').textContent = '$' + subtotal.toFixed(2);
    document.getElementById('taxDisplay').textContent = '$' + tax.toFixed(2);
    document.getElementById('totalDisplay').textContent = '$' + total.toFixed(2);
    document.getElementById('payTotal').textContent = '$' + total.toFixed(2);
    document.getElementById('orderTotal').textContent = '$' + total.toFixed(2);

    document.getElementById('orderSummary').innerHTML = cart.map(i =>
        `<div class="d-flex justify-content-between"><span>${i.quantity}x ${i.name}</span><span>$${(i.price * i.quantity).toFixed(2)}</span></div>`
    ).join('');
}

function getTotal() {
    return cart.reduce((sum, i) => sum + i.price * i.quantity * (1 + i.tax / 100), 0);
}

function goToStep(step) {
    if (step === 2 && cart.length === 0) return;

    currentStep = step;
    ['step1', 'step2', 'step3'].forEach((id, i) => {
        document.getElementById(id).classList.toggle('active', i + 1 === step);
        const indicator = document.getElementById(`step${i+1}-indicator`);
        indicator.classList.remove('active', 'done');
        if (i + 1 < step) indicator.classList.add('done');
        if (i + 1 === step) indicator.classList.add('active');
    });

    if (step === 3) {
        const total = getTotal();
        document.getElementById('paidAmount').value = total.toFixed(2);
        calcChange();
    }
}

document.querySelectorAll('input[name="saleType"]').forEach(r => {
    r.addEventListener('change', () => {
        const isCredit = r.value === 'credit';
        document.getElementById('dueDateGroup').classList.toggle('d-none', !isCredit);
        document.getElementById('cashPaidGroup').classList.toggle('d-none', isCredit);
    });
});

function calcChange() {
    const total = getTotal();
    const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    const change = paid - total;

    const display = document.getElementById('changeDisplay');
    const changeAmt = document.getElementById('changeAmount');

    if (paid > 0 && change >= 0) {
        display.style.display = '';
        changeAmt.textContent = '$' + change.toFixed(2);
    } else {
        display.style.display = 'none';
    }
}

// Numpad
document.querySelectorAll('.numpad-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const input = document.getElementById('paidAmount');
        const key = btn.dataset.key;
        if (key === '⌫') {
            input.value = input.value.slice(0, -1) || '0';
        } else {
            input.value = (input.value === '0' ? '' : input.value) + key;
        }
        calcChange();
    });
});

// Payment methods
document.querySelectorAll('.pay-method').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.pay-method').forEach(b => b.classList.remove('active', 'btn-primary'));
        btn.classList.add('active', 'btn-primary');
    });
});

// Category filters
document.querySelectorAll('.category-filter').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.category-filter').forEach(b => {
            b.classList.remove('btn-primary');
            b.classList.add('btn-outline-secondary');
        });
        btn.classList.add('btn-primary');
        btn.classList.remove('btn-outline-secondary');

        const cat = btn.dataset.category;
        document.querySelectorAll('.product-card').forEach(card => {
            card.style.display = !cat || card.dataset.category === cat ? '' : 'none';
        });
    });
});

// Product search
document.getElementById('productSearch').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.product-card').forEach(card => {
        const match = card.dataset.name.toLowerCase().includes(q) ||
                      card.dataset.sku?.toLowerCase().includes(q);
        card.style.display = match ? '' : 'none';
    });
});

async function processSale() {
    const btn = document.getElementById('btnProcessSale');
    const saleType = document.querySelector('input[name="saleType"]:checked').value;
    const method = document.querySelector('.pay-method.active')?.dataset.method || 'cash';
    const paid = saleType === 'credit' ? 0 : parseFloat(document.getElementById('paidAmount').value || 0);
    const total = getTotal();
    const customerId = document.getElementById('customerSelect').value;
    const dueDate = document.getElementById('dueDate').value;

    if (saleType === 'credit' && !customerId) {
        alert('Para ventas al crédito debes seleccionar un cliente.');
        return;
    }
    if (saleType === 'credit' && !dueDate) {
        alert('Ingresa la fecha de vencimiento.');
        return;
    }
    if (saleType === 'cash' && paid < total) {
        if (!confirm('El monto recibido es menor al total. ¿Continuar?')) return;
    }

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Procesando...';

    const payload = {
        customer_id: customerId || null,
        type: saleType,
        payment_method: method,
        paid_amount: saleType === 'credit' ? 0 : paid,
        due_date: dueDate || null,
        items: cart.map(i => ({
            product_id: i.product_id,
            quantity: i.quantity,
            unit_price: i.price,
            discount: i.discount,
        })),
    };

    try {
        const response = await fetch(`/pos/terminal/${sessionId}/sale`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify(payload),
        });

        const data = await response.json();

        if (data.success) {
            document.getElementById('receiptNumber').textContent = data.invoice_number;
            document.getElementById('receiptTotal').textContent = 'Total: $' + parseFloat(data.total).toFixed(2);

            const changeEl = document.getElementById('receiptChange');
            if (data.change > 0) {
                changeEl.style.display = '';
                changeEl.textContent = 'Cambio: $' + parseFloat(data.change).toFixed(2);
            } else {
                changeEl.style.display = 'none';
            }

            // Actualizar link del ticket térmico
            document.getElementById('ticketLink').href = '/invoices/' + data.invoice_id + '/ticket';

            new bootstrap.Modal(document.getElementById('receiptModal')).show();
        } else {
            alert('Error al procesar la venta. Intenta de nuevo.');
        }
    } catch (e) {
        alert('Error de conexión. Verifica e intenta de nuevo.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle me-2"></i>CONFIRMAR VENTA';
    }
}

function newSale() {
    cart = [];
    renderCart();
    goToStep(1);
    document.getElementById('customerSelect').value = '';
    document.getElementById('paidAmount').value = '';
    document.getElementById('dueDate').value = '';
    document.querySelector('input[name="saleType"][value="cash"]').checked = true;
    document.getElementById('dueDateGroup').classList.add('d-none');
    document.getElementById('cashPaidGroup').classList.remove('d-none');
    bootstrap.Modal.getInstance(document.getElementById('receiptModal'))?.hide();
}

function printReceipt() {
    window.print();
}
</script>
@endpush
