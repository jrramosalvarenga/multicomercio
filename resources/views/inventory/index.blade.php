@extends('layouts.app')
@section('title', 'Inventario')
@section('breadcrumb')
    <li class="breadcrumb-item active">Inventario</li>
@endsection

@push('styles')
<style>
    .stock-bar-wrap { width: 100%; background: #e2e8f0; border-radius: 4px; height: 8px; }
    .stock-bar      { height: 8px; border-radius: 4px; transition: width .3s; }
    .stock-ok       { background: #16a34a; }
    .stock-low      { background: #f59e0b; }
    .stock-out      { background: #dc2626; }

    .val-card { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.1rem 1.25rem; }
    .val-card .label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: .05em; color: #64748b; font-weight: 600; }
    .val-card .value { font-size: 1.5rem; font-weight: 700; line-height: 1.2; }
</style>
@endpush

@section('content')

<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-boxes me-2 text-primary"></i>Inventario de Productos</h5>
    <div class="d-flex gap-2">
        <a href="{{ route('inventory.alerts') }}" class="btn btn-warning btn-sm">
            <i class="bi bi-exclamation-triangle me-1"></i>Alertas
            @if(($totals->low_stock + $totals->out_of_stock) > 0)
                <span class="badge bg-dark ms-1">{{ $totals->low_stock + $totals->out_of_stock }}</span>
            @endif
        </a>
        <a href="{{ route('inventory.movements') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left-right me-1"></i>Movimientos
        </a>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#adjustModal">
            <i class="bi bi-plus-slash-minus me-1"></i>Ajustar Stock
        </button>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i>Imprimir
        </button>
    </div>
</div>

{{-- Tarjetas de resumen --}}
<div class="row g-3 mb-4">
    @php $sym = $company->currency_symbol; @endphp

    <div class="col-6 col-md-2">
        <div class="val-card text-center">
            <div class="label">Productos</div>
            <div class="value text-primary">{{ number_format($totals->total_products) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="val-card text-center">
            <div class="label">Total Unidades</div>
            <div class="value">{{ number_format($totals->total_units, 2) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="val-card text-center">
            <div class="label">Valor en Costo</div>
            <div class="value text-info">{{ $sym }}{{ number_format($totals->total_cost_value, 2) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="val-card text-center">
            <div class="label">Valor en Venta</div>
            <div class="value text-success">{{ $sym }}{{ number_format($totals->total_sale_value, 2) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-1">
        <div class="val-card text-center">
            <div class="label">Stock Bajo</div>
            <div class="value text-warning">{{ $totals->low_stock }}</div>
        </div>
    </div>
    <div class="col-6 col-md-1">
        <div class="val-card text-center">
            <div class="label">Agotado</div>
            <div class="value text-danger">{{ $totals->out_of_stock }}</div>
        </div>
    </div>
</div>

{{-- Filtros --}}
<div class="form-card mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <input type="text" name="search" class="form-control"
                   placeholder="Buscar por nombre o SKU..."
                   value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
            <select name="category_id" class="form-select">
                <option value="">Todas las categorías</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Todos los estados</option>
                <option value="ok"  {{ request('status') == 'ok'  ? 'selected' : '' }}>✅ Stock normal</option>
                <option value="low" {{ request('status') == 'low' ? 'selected' : '' }}>⚠️ Stock bajo</option>
                <option value="out" {{ request('status') == 'out' ? 'selected' : '' }}>❌ Agotado</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-search"></i></button>
            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x"></i></a>
        </div>
    </form>
</div>

{{-- Tabla principal --}}
<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>SKU</th>
                    <th class="text-center">Unidad</th>
                    <th class="text-center" style="width:120px">Stock Actual</th>
                    <th class="text-center" style="width:100px">Mínimo</th>
                    <th style="width:160px">Nivel</th>
                    <th class="text-end">Costo Unit.</th>
                    <th class="text-end">Precio Venta</th>
                    <th class="text-end">Valor Costo</th>
                    <th class="text-end">Valor Venta</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                @php
                    $pct = $product->min_stock > 0
                        ? min(100, ($product->stock / ($product->min_stock * 2)) * 100)
                        : ($product->stock > 0 ? 100 : 0);

                    if ($product->stock <= 0)              { $barClass = 'stock-out'; $badge = ['danger',  'Agotado']; }
                    elseif ($product->stock <= $product->min_stock) { $barClass = 'stock-low'; $badge = ['warning', 'Stock bajo']; }
                    else                                   { $barClass = 'stock-ok';  $badge = ['success', 'Normal']; }

                    $costValue = $product->stock * $product->cost;
                    $saleValue = $product->stock * $product->price;
                @endphp
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if($product->primaryImage)
                                <img src="{{ asset('storage/'.$product->primaryImage->path) }}"
                                     class="rounded" style="width:34px;height:34px;object-fit:cover">
                            @else
                                <div class="rounded bg-light d-flex align-items-center justify-content-center"
                                     style="width:34px;height:34px">
                                    <i class="bi bi-box text-muted" style="font-size:.9rem"></i>
                                </div>
                            @endif
                            <a href="{{ route('products.show', $product) }}"
                               class="fw-semibold text-decoration-none text-dark">
                                {{ $product->name }}
                            </a>
                        </div>
                    </td>
                    <td class="text-muted small">{{ $product->category?->name ?? '—' }}</td>
                    <td class="text-muted small font-monospace">{{ $product->sku ?? '—' }}</td>
                    <td class="text-center text-muted small">{{ $product->unit }}</td>

                    {{-- Stock actual --}}
                    <td class="text-center fw-bold fs-6
                        {{ $product->stock <= 0 ? 'text-danger' : ($barClass === 'stock-low' ? 'text-warning' : '') }}">
                        {{ number_format($product->stock, 2) }}
                    </td>

                    {{-- Mínimo --}}
                    <td class="text-center text-muted small">{{ number_format($product->min_stock, 2) }}</td>

                    {{-- Barra de nivel --}}
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="stock-bar-wrap flex-fill">
                                <div class="stock-bar {{ $barClass }}" style="width:{{ max(2, $pct) }}%"></div>
                            </div>
                            <span class="badge bg-{{ $badge[0] }} badge-status" style="white-space:nowrap">
                                {{ $badge[1] }}
                            </span>
                        </div>
                    </td>

                    <td class="text-end text-muted small">{{ $sym }}{{ number_format($product->cost, 2) }}</td>
                    <td class="text-end text-muted small">{{ $sym }}{{ number_format($product->price, 2) }}</td>
                    <td class="text-end fw-semibold text-info">{{ $sym }}{{ number_format($costValue, 2) }}</td>
                    <td class="text-end fw-semibold text-success">{{ $sym }}{{ number_format($saleValue, 2) }}</td>

                    <td>
                        <button class="btn btn-sm btn-outline-primary"
                                onclick="setAdjustProduct({{ $product->id }}, '{{ addslashes($product->name) }}', {{ $product->stock }})"
                                title="Ajustar stock">
                            <i class="bi bi-plus-slash-minus"></i>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="12" class="text-center text-muted py-5">
                        <i class="bi bi-inbox" style="font-size:2rem"></i>
                        <p class="mt-2 mb-0">No se encontraron productos</p>
                    </td>
                </tr>
                @endforelse
            </tbody>

            {{-- Fila de totales --}}
            @if($products->count() > 0)
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="4">TOTALES (página)</td>
                    <td class="text-center">{{ number_format($products->sum('stock'), 2) }}</td>
                    <td></td><td></td><td></td><td></td>
                    <td class="text-end text-info">
                        {{ $sym }}{{ number_format($products->sum(fn($p) => $p->stock * $p->cost), 2) }}
                    </td>
                    <td class="text-end text-success">
                        {{ $sym }}{{ number_format($products->sum(fn($p) => $p->stock * $p->price), 2) }}
                    </td>
                    <td></td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>

    @if($products->hasPages())
    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top">
        <small class="text-muted">
            Mostrando {{ $products->firstItem() }}–{{ $products->lastItem() }}
            de {{ $products->total() }} productos
        </small>
        {{ $products->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

{{-- Modal ajuste de stock --}}
<div class="modal fade" id="adjustModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-plus-slash-minus me-2 text-primary"></i>Ajustar Stock
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('inventory.adjust') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Producto</label>
                        <select name="product_id" id="adjustProductId" class="form-select select2" required>
                            <option value="">Seleccionar producto...</option>
                            @foreach($products as $p)
                            <option value="{{ $p->id }}" data-stock="{{ $p->stock }}">
                                {{ $p->name }} — Stock: {{ $p->stock }} {{ $p->unit }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Stock actual visible --}}
                    <div class="mb-3 p-3 bg-light rounded" id="currentStockBox" style="display:none">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted small">Stock actual:</span>
                            <span class="fw-bold" id="currentStockLabel">—</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tipo de Movimiento</label>
                        <div class="row g-2">
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="type" id="typeIn" value="in" checked>
                                <label class="btn btn-outline-success w-100" for="typeIn">
                                    <i class="bi bi-arrow-down-circle d-block fs-4 mb-1"></i>
                                    <small>Entrada</small>
                                </label>
                            </div>
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="type" id="typeOut" value="out">
                                <label class="btn btn-outline-danger w-100" for="typeOut">
                                    <i class="bi bi-arrow-up-circle d-block fs-4 mb-1"></i>
                                    <small>Salida</small>
                                </label>
                            </div>
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="type" id="typeAdj" value="adjustment">
                                <label class="btn btn-outline-warning w-100" for="typeAdj">
                                    <i class="bi bi-pencil-square d-block fs-4 mb-1"></i>
                                    <small>Ajuste exacto</small>
                                </label>
                            </div>
                        </div>
                        <div class="text-muted small mt-2" id="typeHint">
                            Entrada: suma al stock actual
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" id="qtyLabel">Cantidad a ingresar</label>
                        <input type="number" name="quantity" id="adjustQty" class="form-control form-control-lg"
                               step="0.001" min="0.001" required placeholder="0">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Motivo / Notas</label>
                        <input type="text" name="notes" class="form-control"
                               placeholder="Ej: compra de mercadería, merma, inventario físico...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>Aplicar Ajuste
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Pre-seleccionar producto desde el botón de la tabla
function setAdjustProduct(id, name, stock) {
    const sel = document.getElementById('adjustProductId');
    sel.value = id;
    $(sel).trigger('change');
    showStockBox(stock);
    new bootstrap.Modal(document.getElementById('adjustModal')).show();
}

// Mostrar stock actual al cambiar producto
document.getElementById('adjustProductId').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    const stock = parseFloat(opt.dataset.stock ?? 0);
    showStockBox(this.value ? stock : null);
});

function showStockBox(stock) {
    const box = document.getElementById('currentStockBox');
    const lbl = document.getElementById('currentStockLabel');
    if (stock !== null) {
        box.style.display = '';
        lbl.textContent = stock;
        lbl.className   = 'fw-bold ' + (stock <= 0 ? 'text-danger' : stock <= 5 ? 'text-warning' : 'text-success');
    } else {
        box.style.display = 'none';
    }
}

// Cambiar hint y label según tipo
const hints = {
    in:         { hint: 'Entrada: suma al stock actual.',             label: 'Cantidad a ingresar' },
    out:        { hint: 'Salida: resta del stock actual.',            label: 'Cantidad a retirar' },
    adjustment: { hint: 'Ajuste exacto: establece el stock correcto.', label: 'Nuevo stock total' },
};
document.querySelectorAll('input[name="type"]').forEach(r => {
    r.addEventListener('change', () => {
        document.getElementById('typeHint').textContent  = hints[r.value].hint;
        document.getElementById('qtyLabel').textContent  = hints[r.value].label;
    });
});

$(document).ready(function() {
    $('#adjustProductId').select2({
        theme: 'bootstrap-5',
        placeholder: 'Seleccionar producto...',
        dropdownParent: $('#adjustModal'),
        width: '100%',
    });
});
</script>
@endpush
