@extends('layouts.app')
@section('title','Contactar Clientes')
@section('breadcrumb')
    <li class="breadcrumb-item active">Contactar Clientes</li>
@endsection
@section('content')

<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-chat-dots me-2 text-success"></i>Contactar Clientes</h5>
    <a href="{{ route('contacts.products') }}" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-share me-1"></i>Compartir Productos
    </a>
</div>

<div class="form-card mb-3">
    <form method="GET" class="row g-2">
        <div class="col-md-6">
            <input type="text" name="search" class="form-control" placeholder="Buscar cliente por nombre o teléfono..."
                   value="{{ request('search') }}">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
            <a href="{{ route('contacts.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x"></i></a>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Teléfono</th>
                    <th>Email</th>
                    <th>Acciones Rápidas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                @php
                    $phone = preg_replace('/[^0-9]/', '', $customer->phone ?? '');
                    if ($phone && !str_starts_with($phone, '504')) $phone = '504'.$phone;
                @endphp
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $customer->name }}</div>
                        @if($customer->document_number)
                            <small class="text-muted">{{ $customer->document_number }}</small>
                        @endif
                    </td>
                    <td>{{ $customer->phone ?? '—' }}</td>
                    <td>{{ $customer->email ?? '—' }}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            {{-- WhatsApp --}}
                            @if($phone)
                            <a href="https://wa.me/{{ $phone }}?text={{ urlencode('Hola '.$customer->name.', le saluda '.$company->name.'.'.(($company->whatsapp)?' Puede contactarnos al wa.me/'.$company->whatsapp:'')) }}"
                               target="_blank" class="btn btn-sm btn-success" title="Enviar WhatsApp">
                                <i class="bi bi-whatsapp me-1"></i>WhatsApp
                            </a>
                            @endif

                            {{-- Llamar --}}
                            @if($customer->phone)
                            <a href="tel:{{ $customer->phone }}" class="btn btn-sm btn-outline-primary" title="Llamar">
                                <i class="bi bi-telephone"></i>
                            </a>
                            @endif

                            {{-- Email --}}
                            @if($customer->email)
                            <a href="mailto:{{ $customer->email }}?subject=Mensaje de {{ $company->name }}"
                               class="btn btn-sm btn-outline-secondary" title="Enviar Email">
                                <i class="bi bi-envelope"></i>
                            </a>
                            @endif

                            {{-- Ver facturas pendientes --}}
                            <a href="{{ route('accounts-receivable.index', ['customer_id' => $customer->id]) }}"
                               class="btn btn-sm btn-outline-warning" title="Ver deuda">
                                <i class="bi bi-clock"></i>
                            </a>

                            {{-- Recordatorio de deuda por WhatsApp --}}
                            @php
                                $debt = $customer->total_debt;
                            @endphp
                            @if($phone && $debt > 0)
                            <a href="https://wa.me/{{ $phone }}?text={{ urlencode('Estimado/a '.$customer->name.', le recordamos que tiene un saldo pendiente de '.$company->currency_symbol.number_format($debt,2).' con '.$company->name.'. Por favor comuníquese con nosotros. Gracias.') }}"
                               target="_blank" class="btn btn-sm btn-warning" title="Recordatorio de deuda: {{ $company->currency_symbol }}{{ number_format($debt,2) }}">
                                <i class="bi bi-bell me-1"></i>{{ $company->currency_symbol }}{{ number_format($debt,2) }}
                            </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center text-muted py-4">No se encontraron clientes</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($customers->hasPages())
    <div class="d-flex justify-content-center p-3">{{ $customers->links('pagination::bootstrap-5') }}</div>
    @endif
</div>

{{-- Tip --}}
<div class="alert alert-info mt-3">
    <i class="bi bi-lightbulb me-2"></i>
    <strong>Tip:</strong> Para que aparezca el botón de recordatorio de deuda, el cliente debe tener cuentas por cobrar pendientes. El botón muestra el saldo total y abre WhatsApp con el mensaje automático.
</div>
@endsection
