@extends('layouts.app')
@section('title', 'Devoluciones')
@section('breadcrumb')
    <li class="breadcrumb-item active">Devoluciones</li>
@endsection
@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">Devoluciones</h5>
</div>

<div class="form-card mb-3">
    <form method="GET" class="row g-2">
        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="">Todos los estados</option>
                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pendiente</option>
                <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Aprobada</option>
                <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rechazada</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
            <a href="{{ route('returns.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x"></i></a>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>N° Devolución</th><th>Factura</th><th>Cliente</th><th>Motivo</th><th class="text-end">Total</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
            <tbody>
                @forelse($returns as $return)
                @php $sb = ['pending'=>'warning','approved'=>'success','rejected'=>'danger']; @endphp
                <tr>
                    <td><a href="{{ route('returns.show', $return) }}" class="fw-semibold">{{ $return->return_number }}</a></td>
                    <td><a href="{{ route('invoices.show', $return->invoice) }}">{{ $return->invoice->invoice_number }}</a></td>
                    <td>{{ $return->invoice->customer?->name ?? 'Consumidor Final' }}</td>
                    <td class="text-muted small">{{ Str::limit($return->reason, 40) }}</td>
                    <td class="text-end fw-semibold">${{ number_format($return->total, 2) }}</td>
                    <td><span class="badge bg-{{ $sb[$return->status] ?? 'secondary' }}">{{ ucfirst($return->status) }}</span></td>
                    <td class="text-muted small">{{ $return->created_at->format('d/m/Y') }}</td>
                    <td><a href="{{ route('returns.show', $return) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No hay devoluciones</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($returns->hasPages())
    <div class="d-flex justify-content-center p-3">{{ $returns->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
