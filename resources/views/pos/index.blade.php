@extends('layouts.app')

@section('title', 'Punto de Venta')

@section('content')
<div class="text-center py-5">
    <div class="mb-4">
        <div class="stat-icon bg-primary bg-opacity-10 text-primary mx-auto" style="width:80px;height:80px;font-size:2rem;border-radius:20px;">
            <i class="bi bi-display"></i>
        </div>
    </div>
    <h4 class="fw-bold">Punto de Venta</h4>

    @if($activeSession)
        <p class="text-muted">Tienes una sesión abierta desde <strong>{{ $activeSession->opened_at->format('d/m/Y H:i') }}</strong></p>
        <div class="d-flex gap-2 justify-content-center">
            <a href="{{ route('pos.terminal', $activeSession) }}" class="btn btn-primary btn-lg">
                <i class="bi bi-display me-2"></i>Ir al Terminal
            </a>
            <form action="{{ route('pos.close-session', $activeSession) }}" method="POST" class="d-inline">
                @csrf
                <input type="hidden" name="closing_amount" value="0">
                <button type="button" class="btn btn-outline-danger btn-lg" onclick="confirmClose({{ $activeSession->id }})">
                    <i class="bi bi-x-circle me-2"></i>Cerrar Sesión
                </button>
            </form>
        </div>
    @else
        <p class="text-muted">Abre una sesión de caja para comenzar a vender</p>

        <div class="form-card mx-auto" style="max-width:380px;">
            <h6 class="fw-semibold mb-3">Abrir Nueva Sesión de Caja</h6>
            <form action="{{ route('pos.open-session') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Monto de Apertura (Efectivo en Caja)</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" name="opening_amount" class="form-control" step="0.01" min="0" value="0" required>
                    </div>
                </div>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-unlock me-2"></i>Abrir Caja
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-3">
            <a href="{{ route('pos.sessions') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-clock-history me-1"></i>Historial de Sesiones
            </a>
        </div>
    @endif
</div>
@endsection
