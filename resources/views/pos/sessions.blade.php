@extends('layouts.app')
@section('title', 'Sesiones de Caja')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pos.index') }}">POS</a></li>
    <li class="breadcrumb-item active">Sesiones</li>
@endsection
@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">Historial de Sesiones de Caja</h5>
    <a href="{{ route('pos.index') }}" class="btn btn-primary"><i class="bi bi-display me-1"></i>Ir al POS</a>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Cajero</th><th>Apertura</th><th>Cierre</th><th class="text-end">Monto Inicial</th><th class="text-end">Ventas</th><th class="text-end">Monto Final</th><th class="text-end">Diferencia</th><th>Estado</th></tr></thead>
            <tbody>
                @forelse($sessions as $session)
                <tr>
                    <td class="fw-semibold">{{ $session->user->name }}</td>
                    <td>{{ $session->opened_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $session->closed_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td class="text-end">${{ number_format($session->opening_amount, 2) }}</td>
                    <td class="text-end text-success">${{ number_format($session->total_sales, 2) }}</td>
                    <td class="text-end">${{ number_format($session->closing_amount ?? 0, 2) }}</td>
                    <td class="text-end {{ ($session->difference ?? 0) < 0 ? 'text-danger' : (($session->difference ?? 0) > 0 ? 'text-success' : '') }}">
                        {{ $session->difference !== null ? '$' . number_format($session->difference, 2) : '-' }}
                    </td>
                    <td><span class="badge bg-{{ $session->status === 'open' ? 'success' : 'secondary' }}">{{ $session->status === 'open' ? 'Abierta' : 'Cerrada' }}</span></td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Sin sesiones registradas</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($sessions->hasPages())
    <div class="d-flex justify-content-center p-3">{{ $sessions->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
