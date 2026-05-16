@extends('layouts.app')

@section('title', 'Nuevo Producto')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Productos</a></li>
    <li class="breadcrumb-item active">Nuevo</li>
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">Nuevo Producto</h5>
</div>

<form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="row g-3">
        <div class="col-md-8">
            <div class="form-card mb-3">
                <h6 class="fw-semibold mb-3">Información General</h6>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Nombre del Producto *</label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">SKU</label>
                        <input type="text" name="sku" class="form-control" value="{{ old('sku') }}" placeholder="Código interno">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Código de Barras</label>
                        <input type="text" name="barcode" class="form-control" value="{{ old('barcode') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Categoría</label>
                        <select name="category_id" class="form-select select2">
                            <option value="">Sin categoría</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Descripción</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Descripción del producto...">{{ old('description') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="form-card mb-3">
                <h6 class="fw-semibold mb-3">Precios e Inventario</h6>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Precio de Venta *</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" name="price" class="form-control @error('price') is-invalid @enderror"
                                   value="{{ old('price', 0) }}" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Costo</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" name="cost" class="form-control" value="{{ old('cost', 0) }}" step="0.01" min="0">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">IVA (%)</label>
                        <input type="number" name="tax_rate" class="form-control" value="{{ old('tax_rate', 0) }}" step="0.01" min="0" max="100">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Unidad</label>
                        <select name="unit" class="form-select">
                            @foreach(['unidad','kg','gramo','litro','ml','metro','cm','caja','paquete','docena'] as $u)
                            <option value="{{ $u }}" {{ old('unit') == $u ? 'selected' : '' }}>{{ ucfirst($u) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Stock Inicial</label>
                        <input type="number" name="stock" class="form-control" value="{{ old('stock', 0) }}" step="0.001" min="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Stock Mínimo</label>
                        <input type="number" name="min_stock" class="form-control" value="{{ old('min_stock', 0) }}" step="0.001" min="0">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="track_inventory" id="trackInv" value="1" checked>
                            <label class="form-check-label" for="trackInv">Controlar inventario</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-card">
                <h6 class="fw-semibold mb-3">Imágenes del Producto</h6>
                <div class="border-2 border-dashed rounded-3 p-4 text-center" id="dropZone"
                     ondragover="event.preventDefault()" ondrop="handleDrop(event)" style="border: 2px dashed #dee2e6; cursor: pointer">
                    <i class="bi bi-cloud-upload text-muted" style="font-size:2rem"></i>
                    <p class="text-muted mt-2 mb-1">Arrastra imágenes aquí o</p>
                    <label class="btn btn-outline-primary btn-sm" for="imageInput">Seleccionar archivos</label>
                    <input type="file" id="imageInput" name="images[]" accept="image/*" multiple style="display:none" onchange="previewImages(this)">
                    <p class="text-muted small mt-2">JPG, PNG, WebP - Máx 2MB por imagen</p>
                </div>
                <div id="imagePreview" class="d-flex flex-wrap gap-2 mt-3"></div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-card sticky-top" style="top: 1rem">
                <h6 class="fw-semibold mb-3">Resumen</h6>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-check-circle me-2"></i>Crear Producto
                    </button>
                    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
                @if($errors->any())
                <div class="alert alert-danger mt-3">
                    <ul class="mb-0 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
function previewImages(input) {
    const preview = document.getElementById('imagePreview');
    Array.from(input.files).forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
            const div = document.createElement('div');
            div.className = 'position-relative';
            div.innerHTML = `<img src="${e.target.result}" class="rounded" style="width:80px;height:80px;object-fit:cover">`;
            preview.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
}

function handleDrop(e) {
    e.preventDefault();
    const input = document.getElementById('imageInput');
    const dt = new DataTransfer();
    Array.from(e.dataTransfer.files).filter(f => f.type.startsWith('image/')).forEach(f => dt.items.add(f));
    input.files = dt.files;
    previewImages(input);
}

document.getElementById('dropZone').addEventListener('click', () => {
    document.getElementById('imageInput').click();
});
</script>
@endpush
