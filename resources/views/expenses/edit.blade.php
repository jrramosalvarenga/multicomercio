@extends('layouts.app')
@section('title', 'Editar Gasto')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('expenses.index') }}">Gastos</a></li>
    <li class="breadcrumb-item active">Editar</li>
@endsection
@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <h5 class="fw-bold mb-4">Editar Gasto</h5>
        <form action="{{ route('expenses.update', $expense) }}" method="POST" enctype="multipart/form-data" class="form-card">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Descripción *</label>
                    <input type="text" name="description" class="form-control" value="{{ old('description', $expense->description) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Categoría</label>
                    <select name="category_id" class="form-select select2">
                        <option value="">Sin categoría</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $expense->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Monto *</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" name="amount" class="form-control" step="0.01" min="0.01" value="{{ old('amount', $expense->amount) }}" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Fecha *</label>
                    <input type="date" name="date" class="form-control" value="{{ old('date', $expense->date->toDateString()) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Método de Pago</label>
                    <select name="payment_method" class="form-select">
                        @foreach(['cash'=>'Efectivo','card'=>'Tarjeta','transfer'=>'Transferencia','check'=>'Cheque','other'=>'Otro'] as $v => $l)
                        <option value="{{ $v }}" {{ $expense->payment_method == $v ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Referencia</label>
                    <input type="text" name="reference" class="form-control" value="{{ old('reference', $expense->reference) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">Notas</label>
                    <textarea name="notes" class="form-control" rows="2">{{ old('notes', $expense->notes) }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Nuevo Adjunto</label>
                    <input type="file" name="attachment" class="form-control" accept="image/*,.pdf">
                    @if($expense->attachment)
                    <div class="mt-1 small text-muted">Actual: <a href="{{ asset('storage/' . $expense->attachment) }}" target="_blank">Ver adjunto</a></div>
                    @endif
                </div>
                <div class="col-12 d-flex justify-content-end gap-2">
                    <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Guardar</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
