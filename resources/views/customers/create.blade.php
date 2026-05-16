@extends('layouts.app')
@section('title', 'Nuevo Cliente')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customers.index') }}">Clientes</a></li>
    <li class="breadcrumb-item active">Nuevo</li>
@endsection
@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <h5 class="fw-bold mb-4">Nuevo Cliente</h5>
        <form action="{{ route('customers.store') }}" method="POST" class="form-card">
            @csrf
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Nombre Completo *</label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tipo de Documento</label>
                    <select name="document_type" class="form-select">
                        <option value="cedula">Cédula</option>
                        <option value="ruc">RUC</option>
                        <option value="passport">Pasaporte</option>
                        <option value="other">Otro</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Número de Documento</label>
                    <input type="text" name="document_number" class="form-control" value="{{ old('document_number') }}" maxlength="20">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Teléfono</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Correo Electrónico</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                </div>
                <div class="col-12">
                    <label class="form-label">Dirección</label>
                    <input type="text" name="address" class="form-control" value="{{ old('address') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Tipo de Pago Permitido</label>
                    <select name="payment_type" class="form-select">
                        <option value="both">Contado y Crédito</option>
                        <option value="cash">Solo Contado</option>
                        <option value="credit">Solo Crédito</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Límite de Crédito</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" name="credit_limit" class="form-control" value="{{ old('credit_limit', 0) }}" step="0.01" min="0">
                    </div>
                </div>
                <div class="col-12 d-flex justify-content-end gap-2 mt-2">
                    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle me-1"></i>Crear Cliente</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
