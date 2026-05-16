@extends('layouts.app')

@section('title', 'Editar Producto')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Productos</a></li>
    <li class="breadcrumb-item"><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></li>
    <li class="breadcrumb-item active">Editar</li>
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">Editar Producto</h5>
</div>

<form action="{{ route('products.update', $product) }}" method="POST" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-md-8">
            <div class="form-card mb-3">
                <h6 class="fw-semibold mb-3">Información General</h6>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Nombre *</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $product->name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">SKU</label>
                        <input type="text" name="sku" class="form-control" value="{{ old('sku', $product->sku) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Código de Barras</label>
                        <input type="text" name="barcode" class="form-control" value="{{ old('barcode', $product->barcode) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Categoría</label>
                        <select name="category_id" class="form-select select2">
                            <option value="">Sin categoría</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ $product->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Descripción</label>
                        <textarea name="description" class="form-control" rows="3">{{ old('description', $product->description) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="form-card mb-3">
                <h6 class="fw-semibold mb-3">Precios</h6>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Precio de Venta *</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" name="price" class="form-control" value="{{ old('price', $product->price) }}" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Costo</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" name="cost" class="form-control" value="{{ old('cost', $product->cost) }}" step="0.01" min="0">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">IVA (%)</label>
                        <input type="number" name="tax_rate" class="form-control" value="{{ old('tax_rate', $product->tax_rate) }}" step="0.01" min="0" max="100">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Unidad</label>
                        <select name="unit" class="form-select">
                            @foreach(['unidad','kg','gramo','litro','ml','metro','cm','caja','paquete','docena'] as $u)
                            <option value="{{ $u }}" {{ $product->unit == $u ? 'selected' : '' }}>{{ ucfirst($u) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Stock Mínimo</label>
                        <input type="number" name="min_stock" class="form-control" value="{{ old('min_stock', $product->min_stock) }}" step="0.001" min="0">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="track_inventory" id="trackInv" value="1" {{ $product->track_inventory ? 'checked' : '' }}>
                            <label class="form-check-label" for="trackInv">Controlar inventario</label>
                        </div>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1" {{ $product->is_active ? 'checked' : '' }}>
                            <label class="form-check-label" for="isActive">Producto activo</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-card">
                <h6 class="fw-semibold mb-3">Agregar Nuevas Imágenes</h6>
                <input type="file" name="images[]" accept="image/*" multiple class="form-control">
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-card sticky-top" style="top:1rem">
                <h6 class="fw-semibold mb-3">Acciones</h6>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-2"></i>Guardar Cambios
                    </button>
                    <a href="{{ route('products.show', $product) }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
                <hr>
                <div class="alert alert-info small mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Para ajustar el stock usa el botón "Ajustar Stock" en la vista del producto.
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
