@extends('layouts.app')
@section('title', 'Alertas de Stock')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('inventory.index') }}">Inventario</a></li>
    <li class="breadcrumb-item active">Alertas</li>
@endsection

@section('content')

<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">
        <i class="bi bi-exclamation-triangle me-2 text-warning"></i>Alertas de Stock
    </h5>
    <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver al Inventario
    </a>
</div>

{{-- Agotados --}}
@if($outOfStock->count() > 0)
<div class="mb-4">
    <h6 class="fw-bold text-danger mb-3">
        <i class="bi bi-x-circle-fill me-2"></i>Productos Agotados ({{ $outOfStock->count() }})
    </h6>
    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>SKU</th>
                        <th class="text-center">Stock</th>
                        <th class="text-end">Precio</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($outOfStock as $product)
                    <tr class="table-danger">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($product->primaryImage)
                                    <img src="{{ asset('storage/'.$product->primaryImage->path) }}"
                                         class="rounded" style="width:32px;height:32px;object-fit:cover">
                                @else
                                    <div class="rounded bg-danger bg-opacity-10 d-flex align-items-center justify-content-center"
                                         style="width:32px;height:32px">
                                        <i class="bi bi-box text-danger" style="font-size:.85rem"></i>
                                    </div>
                                @endif
                                <a href="{{ route('products.show', $product) }}"
                                   class="fw-semibold text-decoration-none">{{ $product->name }}</a>
                            </div>
                        </td>
                        <td class="text-muted small">{{ $product->category?->name ?? '—' }}</td>
                        <td class="text-muted small font-monospace">{{ $product->sku ?? '—' }}</td>
                        <td class="text-center">
                            <span class="badge bg-danger fs-6 px-3">
                                {{ number_format($product->stock, 2) }} {{ $product->unit }}
                            </span>
                        </td>
                        <td class="text-end">{{ $company->currency_symbol }}{{ number_format($product->price, 2) }}</td>
                        <td>
                            <a href="{{ route('products.show', $product) }}"
                               class="btn btn-sm btn-danger">
                                <i class="bi bi-plus-slash-minus me-1"></i>Reponer
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

{{-- Stock Bajo --}}
@if($lowStock->count() > 0)
<div class="mb-4">
    <h6 class="fw-bold text-warning mb-3">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>Stock Bajo ({{ $lowStock->count() }})
    </h6>
    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th class="text-center">Stock Actual</th>
                        <th class="text-center">Stock Mínimo</th>
                        <th class="text-center">Unidad</th>
                        <th style="width:180px">Nivel</th>
                        <th class="text-end">Precio</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lowStock as $product)
                    @php
                        $pct = $product->min_stock > 0
                            ? min(100, ($product->stock / ($product->min_stock * 2)) * 100)
                            : 50;
                    @endphp
                    <tr class="table-warning">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if($product->primaryImage)
                                    <img src="{{ asset('storage/'.$product->primaryImage->path) }}"
                                         class="rounded" style="width:32px;height:32px;object-fit:cover">
                                @else
                                    <div class="rounded bg-warning bg-opacity-10 d-flex align-items-center justify-content-center"
                                         style="width:32px;height:32px">
                                        <i class="bi bi-box text-warning" style="font-size:.85rem"></i>
                                    </div>
                                @endif
                                <a href="{{ route('products.show', $product) }}"
                                   class="fw-semibold text-decoration-none">{{ $product->name }}</a>
                            </div>
                        </td>
                        <td class="text-muted small">{{ $product->category?->name ?? '—' }}</td>
                        <td class="text-center fw-bold text-warning fs-6">
                            {{ number_format($product->stock, 2) }}
                        </td>
                        <td class="text-center text-muted">{{ number_format($product->min_stock, 2) }}</td>
                        <td class="text-center text-muted small">{{ $product->unit }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="flex-fill bg-light rounded" style="height:8px">
                                    <div class="rounded bg-warning" style="height:8px;width:{{ max(4, $pct) }}%"></div>
                                </div>
                                <span class="text-muted small" style="white-space:nowrap">
                                    {{ number_format($pct, 0) }}%
                                </span>
                            </div>
                        </td>
                        <td class="text-end">{{ $company->currency_symbol }}{{ number_format($product->price, 2) }}</td>
                        <td>
                            <a href="{{ route('products.show', $product) }}"
                               class="btn btn-sm btn-warning">
                                <i class="bi bi-plus-slash-minus me-1"></i>Reponer
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

@if($outOfStock->count() === 0 && $lowStock->count() === 0)
<div class="form-card text-center py-5">
    <i class="bi bi-check-circle-fill text-success" style="font-size:3rem"></i>
    <h5 class="fw-bold mt-3 text-success">¡Todo en orden!</h5>
    <p class="text-muted">No hay productos agotados ni con stock bajo en este momento.</p>
    <a href="{{ route('inventory.index') }}" class="btn btn-outline-primary mt-2">
        Ver inventario completo
    </a>
</div>
@endif

@endsection
