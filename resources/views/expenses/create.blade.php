@extends('layouts.app')
@section('title', 'Nuevo Gasto')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('expenses.index') }}">Gastos</a></li>
    <li class="breadcrumb-item active">Nuevo</li>
@endsection
@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <h5 class="fw-bold mb-4">Registrar Gasto</h5>
        <form action="{{ route('expenses.store') }}" method="POST" enctype="multipart/form-data" class="form-card">
            @csrf
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Descripción *</label>
                    <input type="text" name="description" class="form-control" value="{{ old('description') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Categoría</label>
                    <select name="category_id" class="form-select select2">
                        <option value="">Sin categoría</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Monto *</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" name="amount" class="form-control" step="0.01" min="0.01" value="{{ old('amount') }}" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Fecha *</label>
                    <input type="date" name="date" class="form-control" value="{{ old('date', now()->toDateString()) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Método de Pago</label>
                    <select name="payment_method" class="form-select">
                        <option value="cash">Efectivo</option>
                        <option value="card">Tarjeta</option>
                        <option value="transfer">Transferencia</option>
                        <option value="check">Cheque</option>
                        <option value="other">Otro</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Número de Referencia</label>
                    <input type="text" name="reference" class="form-control" value="{{ old('reference') }}" placeholder="Factura, recibo, etc.">
                </div>
                <div class="col-12">
                    <label class="form-label">Notas</label>
                    <textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Adjunto (Factura/Recibo)</label>
                    <input type="file" name="attachment" class="form-control" accept="image/*,.pdf">
                </div>
                <div class="col-12 d-flex justify-content-end gap-2">
                    <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Registrar Gasto</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
