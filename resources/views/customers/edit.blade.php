@extends('layouts.app')
@section('title', 'Editar Cliente')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customers.index') }}">Clientes</a></li>
    <li class="breadcrumb-item"><a href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a></li>
    <li class="breadcrumb-item active">Editar</li>
@endsection
@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <h5 class="fw-bold mb-4">Editar Cliente</h5>
        <form action="{{ route('customers.update', $customer) }}" method="POST" class="form-card">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Nombre Completo *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $customer->name) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tipo de Documento</label>
                    <select name="document_type" class="form-select">
                        @foreach(['cedula' => 'Cédula', 'ruc' => 'RUC', 'passport' => 'Pasaporte', 'other' => 'Otro'] as $val => $label)
                        <option value="{{ $val }}" {{ $customer->document_type == $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Número de Documento</label>
                    <input type="text" name="document_number" class="form-control" value="{{ old('document_number', $customer->document_number) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Teléfono</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $customer->phone) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Correo</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $customer->email) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">Dirección</label>
                    <input type="text" name="address" class="form-control" value="{{ old('address', $customer->address) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tipo de Pago</label>
                    <select name="payment_type" class="form-select">
                        @foreach(['both' => 'Contado y Crédito', 'cash' => 'Solo Contado', 'credit' => 'Solo Crédito'] as $val => $label)
                        <option value="{{ $val }}" {{ $customer->payment_type == $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Límite de Crédito</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" name="credit_limit" class="form-control" value="{{ old('credit_limit', $customer->credit_limit) }}" step="0.01" min="0">
                    </div>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1" {{ $customer->is_active ? 'checked' : '' }}>
                        <label class="form-check-label" for="isActive">Cliente activo</label>
                    </div>
                </div>
                <div class="col-12 d-flex justify-content-end gap-2 mt-2">
                    <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Guardar Cambios</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
