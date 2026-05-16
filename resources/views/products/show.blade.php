@extends('layouts.app')

@section('title', $product->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Productos</a></li>
    <li class="breadcrumb-item active">{{ $product->name }}</li>
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h5 class="fw-bold mb-1">{{ $product->name }}</h5>
        <span class="badge bg-{{ $product->is_active ? 'success' : 'secondary' }}">{{ $product->is_active ? 'Activo' : 'Inactivo' }}</span>
        @if($product->isLowStock())<span class="badge bg-warning ms-1">Stock Bajo</span>@endif
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#adjustModal">
            <i class="bi bi-arrow-left-right me-1"></i>Ajustar Stock
        </button>
        <a href="{{ route('products.edit', $product) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil me-1"></i>Editar
        </a>
    </div>
</div>

<div class="row g-3">
    <!-- Images -->
    <div class="col-md-4">
        <div class="form-card">
            @if($product->images->count() > 0)
                @php $primary = $product->images->firstWhere('is_primary', true) ?? $product->images->first(); @endphp
                <img src="{{ asset('storage/' . $primary->path) }}" class="w-100 rounded mb-3" style="max-height:280px;object-fit:cover">

                @if($product->images->count() > 1)
                <div class="d-flex flex-wrap gap-2">
                    @foreach($product->images as $img)
                    <div class="position-relative">
                        <img src="{{ asset('storage/' . $img->path) }}" class="rounded" style="width:60px;height:60px;object-fit:cover;border: 2px solid {{ $img->is_primary ? '#2563eb' : '#e2e8f0' }}">
                        <form method="POST" action="{{ route('products.delete-image', $img) }}" class="position-absolute top-0 end-0">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm p-0" style="width:18px;height:18px;font-size:0.6rem" onclick="return confirm('¿Eliminar imagen?')">×</button>
                        </form>
                    </div>
                    @endforeach
                </div>
                @endif

                <!-- Upload more -->
                <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data" class="mt-3">
                    @csrf @method('PATCH')
                    <input type="file" name="images[]" accept="image/*" multiple class="form-control form-control-sm">
                    <button type="submit" class="btn btn-sm btn-outline-primary mt-1 w-100">Agregar Imágenes</button>
                </form>
            @else
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-image" style="font-size:3rem"></i>
                    <p class="mt-2">Sin imágenes</p>
                    <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data">
                        @csrf @method('PATCH')
                        <input type="file" name="images[]" accept="image/*" multiple class="form-control form-control-sm">
                        <button type="submit" class="btn btn-sm btn-primary mt-2">Subir Imágenes</button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <div class="col-md-8">
        <!-- Details -->
        <div class="form-card mb-3">
            <div class="row g-3">
                <div class="col-md-4">
                    <p class="text-muted small mb-1">Precio de Venta</p>
                    <h4 class="fw-bold text-primary mb-0">${{ number_format($product->price, 2) }}</h4>
                    @if($product->active_offer)
                        <small class="text-success">Oferta: ${{ number_format($product->final_price, 2) }}</small>
                    @endif
                </div>
                <div class="col-md-4">
                    <p class="text-muted small mb-1">Costo</p>
                    <h5 class="fw-semibold mb-0">${{ number_format($product->cost, 2) }}</h5>
                    <small class="text-muted">Margen: {{ $product->cost > 0 ? number_format(($product->price - $product->cost) / $product->cost * 100, 1) : 0 }}%</small>
                </div>
                <div class="col-md-4">
                    <p class="text-muted small mb-1">IVA</p>
                    <h5 class="fw-semibold mb-0">{{ $product->tax_rate }}%</h5>
                </div>
                <div class="col-md-4">
                    <p class="text-muted small mb-1">Stock Actual</p>
                    <h5 class="fw-semibold mb-0 {{ $product->isLowStock() ? 'text-danger' : '' }}">
                        {{ $product->stock }} {{ $product->unit }}
                    </h5>
                    <small class="text-muted">Mínimo: {{ $product->min_stock }}</small>
                </div>
                <div class="col-md-4">
                    <p class="text-muted small mb-1">SKU</p>
                    <p class="fw-semibold mb-0">{{ $product->sku ?? '-' }}</p>
                </div>
                <div class="col-md-4">
                    <p class="text-muted small mb-1">Categoría</p>
                    <p class="fw-semibold mb-0">{{ $product->category?->name ?? 'Sin categoría' }}</p>
                </div>
                @if($product->description)
                <div class="col-12">
                    <p class="text-muted small mb-1">Descripción</p>
                    <p class="mb-0">{{ $product->description }}</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Recent inventory movements -->
        <div class="table-card">
            <div class="p-3 border-bottom">
                <h6 class="fw-semibold mb-0"><i class="bi bi-arrow-left-right me-2 text-primary"></i>Últimos Movimientos de Inventario</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th class="text-center">Cantidad</th>
                            <th>Referencia</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($product->inventoryMovements as $mov)
                        <tr>
                            <td>
                                <span class="badge bg-{{ $mov->type === 'in' || $mov->type === 'return' ? 'success' : ($mov->type === 'out' ? 'danger' : 'secondary') }}">
                                    {{ ['in' => 'Entrada', 'out' => 'Salida', 'adjustment' => 'Ajuste', 'return' => 'Devolución'][$mov->type] }}
                                </span>
                            </td>
                            <td class="text-center">{{ $mov->quantity }}</td>
                            <td class="text-muted small">{{ $mov->reference ?? '-' }}</td>
                            <td class="text-muted small">{{ $mov->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Sin movimientos</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Stock Adjustment Modal -->
<div class="modal fade" id="adjustModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ajustar Stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('products.adjust-stock', $product) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tipo de Movimiento</label>
                        <select name="type" class="form-select" required>
                            <option value="in">Entrada (Suma al stock)</option>
                            <option value="out">Salida (Resta al stock)</option>
                            <option value="adjustment">Ajuste (Establece el stock exacto)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Cantidad (Stock actual: {{ $product->stock }})</label>
                        <input type="number" name="quantity" class="form-control" step="0.001" min="0.001" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notas</label>
                        <input type="text" name="notes" class="form-control" placeholder="Motivo del ajuste...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Aplicar Ajuste</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
