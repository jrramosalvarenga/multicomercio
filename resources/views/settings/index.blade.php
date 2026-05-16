@extends('layouts.app')
@section('title', 'Configuración')
@section('breadcrumb')
    <li class="breadcrumb-item active">Configuración de Empresa</li>
@endsection
@section('content')

<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-gear me-2 text-primary"></i>Configuración de la Empresa</h5>
</div>

<form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf @method('PUT')

    <div class="row g-3">

        {{-- COLUMNA IZQUIERDA --}}
        <div class="col-lg-8">

            {{-- Datos Generales --}}
            <div class="form-card mb-3">
                <h6 class="fw-semibold mb-3 pb-2 border-bottom">
                    <i class="bi bi-building me-2 text-primary"></i>Datos Generales
                </h6>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Nombre de la Empresa *</label>
                        <input type="text" name="name" class="form-control fw-semibold"
                               value="{{ old('name', $company->name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">RTN / RUC</label>
                        <input type="text" name="ruc" class="form-control"
                               value="{{ old('ruc', $company->ruc) }}" placeholder="RTN fiscal">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" name="email" class="form-control"
                               value="{{ old('email', $company->email) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Teléfono</label>
                        <input type="text" name="phone" class="form-control"
                               value="{{ old('phone', $company->phone) }}" placeholder="Ej: +504 9999-9999">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">WhatsApp</label>
                        <div class="input-group">
                            <span class="input-group-text text-success"><i class="bi bi-whatsapp"></i></span>
                            <input type="text" name="whatsapp" class="form-control"
                                   value="{{ old('whatsapp', $company->whatsapp) }}" placeholder="50499999999 (con código país)">
                        </div>
                        <div class="text-muted small mt-1">Sin espacios ni guiones. Ej: 50498765432</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Dirección</label>
                        <input type="text" name="address" class="form-control"
                               value="{{ old('address', $company->address) }}" placeholder="Dirección completa del negocio">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Sitio Web</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-globe"></i></span>
                            <input type="url" name="website" class="form-control"
                                   value="{{ old('website', $company->website) }}" placeholder="https://...">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Facebook</label>
                        <div class="input-group">
                            <span class="input-group-text text-primary"><i class="bi bi-facebook"></i></span>
                            <input type="text" name="facebook" class="form-control"
                                   value="{{ old('facebook', $company->facebook) }}" placeholder="URL o nombre de página">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Instagram</label>
                        <div class="input-group">
                            <span class="input-group-text" style="color:#E1306C"><i class="bi bi-instagram"></i></span>
                            <input type="text" name="instagram" class="form-control"
                                   value="{{ old('instagram', $company->instagram) }}" placeholder="@usuario">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Facturación --}}
            <div class="form-card mb-3">
                <h6 class="fw-semibold mb-3 pb-2 border-bottom">
                    <i class="bi bi-receipt me-2 text-primary"></i>Configuración de Facturación
                </h6>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Moneda</label>
                        <select name="currency" class="form-select">
                            <option value="HNL" {{ ($company->currency ?? 'HNL') == 'HNL' ? 'selected' : '' }}>Lempira (HNL)</option>
                            <option value="USD" {{ $company->currency == 'USD' ? 'selected' : '' }}>Dólar (USD)</option>
                            <option value="EUR" {{ $company->currency == 'EUR' ? 'selected' : '' }}>Euro (EUR)</option>
                            <option value="GTQ" {{ $company->currency == 'GTQ' ? 'selected' : '' }}>Quetzal (GTQ)</option>
                            <option value="NIO" {{ $company->currency == 'NIO' ? 'selected' : '' }}>Córdoba (NIO)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Símbolo</label>
                        <input type="text" name="currency_symbol" class="form-control"
                               value="{{ old('currency_symbol', $company->currency_symbol ?? 'L') }}" maxlength="5" placeholder="L">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">ISV (%) por defecto</label>
                        <div class="input-group">
                            <input type="number" name="tax_rate" class="form-control"
                                   value="{{ old('tax_rate', $company->tax_rate ?? 15) }}" step="0.01" min="0" max="100">
                            <span class="input-group-text">%</span>
                        </div>
                        <div class="text-muted small mt-1">Honduras: ISV 15%</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Prefijo de Factura</label>
                        <input type="text" name="invoice_prefix" class="form-control"
                               value="{{ old('invoice_prefix', $company->invoice_prefix ?? 'FAC') }}" maxlength="10"
                               placeholder="FAC">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Pie de página en facturas</label>
                        <textarea name="invoice_footer" class="form-control" rows="2"
                                  placeholder="Ej: Gracias por su compra. No se aceptan devoluciones después de 7 días.">{{ old('invoice_footer', $company->invoice_footer) }}</textarea>
                    </div>
                </div>
            </div>

        </div>

        {{-- COLUMNA DERECHA - Logo y acciones --}}
        <div class="col-lg-4">
            <div class="form-card mb-3">
                <h6 class="fw-semibold mb-3 pb-2 border-bottom">
                    <i class="bi bi-image me-2 text-primary"></i>Logo de la Empresa
                </h6>

                <div class="text-center mb-3">
                    @if($company->logo)
                        <img src="{{ asset('storage/' . $company->logo) }}" alt="Logo"
                             class="img-fluid rounded mb-2" style="max-height:120px; max-width:200px; object-fit:contain;">
                        <div>
                            <form action="{{ route('settings.delete-logo') }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('¿Eliminar el logo?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash me-1"></i>Eliminar logo
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="border rounded p-4 text-muted mb-2">
                            <i class="bi bi-building" style="font-size:3rem"></i>
                            <p class="small mt-1 mb-0">Sin logo</p>
                        </div>
                    @endif
                </div>

                <label class="form-label">{{ $company->logo ? 'Cambiar logo' : 'Subir logo' }}</label>
                <input type="file" name="logo" class="form-control" accept="image/jpg,image/jpeg,image/png,image/webp">
                <div class="text-muted small mt-1">JPG, PNG o WebP. Máx 2MB. Recomendado: fondo transparente.</div>
            </div>

            <div class="form-card mb-3">
                <h6 class="fw-semibold mb-3 pb-2 border-bottom">
                    <i class="bi bi-info-circle me-2 text-primary"></i>Vista previa
                </h6>
                <div class="border rounded p-3 text-center" style="background:#f8fafc">
                    <div class="fw-bold" style="font-family:Georgia,serif;font-style:italic;font-size:1.1rem">
                        {{ $company->name }}
                    </div>
                    @if($company->address)
                    <div class="text-muted small">📍 {{ $company->address }}</div>
                    @endif
                    @if($company->phone)
                    <div class="text-muted small">📞 {{ $company->phone }}</div>
                    @endif
                    @if($company->whatsapp)
                    <div class="text-success small">
                        <i class="bi bi-whatsapp"></i>
                        <a href="https://wa.me/{{ $company->whatsapp }}" target="_blank">
                            +{{ $company->whatsapp }}
                        </a>
                    </div>
                    @endif
                    <div class="mt-2 fw-bold text-primary">{{ $company->currency_symbol ?? 'L' }} · {{ $company->currency ?? 'HNL' }}</div>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-check-circle me-2"></i>Guardar Configuración
                </button>
            </div>
        </div>
    </div>
</form>
@endsection
