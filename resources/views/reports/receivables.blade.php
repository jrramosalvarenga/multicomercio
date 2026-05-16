@extends('layouts.app')
@section('title','Antigüedad de Cartera')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">Reportes</a></li>
    <li class="breadcrumb-item active">Antigüedad de Cartera</li>
@endsection
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-warning"></i>Antigüedad de Cartera</h5>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Imprimir</button>
</div>
<div class="form-card mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Estado</label>
            <select name="status" class="form-select">
                <option value="">Todos</option>
                <option value="pending" {{ $status=='pending'?'selected':'' }}>Pendiente</option>
                <option value="partial" {{ $status=='partial'?'selected':'' }}>Parcial</option>
                <option value="overdue" {{ $status=='overdue'?'selected':'' }}>Vencida</option>
                <option value="paid" {{ $status=='paid'?'selected':'' }}>Pagada</option>
            </select>
        </div>
        <div class="col-auto"><button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Filtrar</button></div>
    </form>
</div>
@php $sym = $company->currency_symbol; @endphp
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="stat-card text-center"><p class="text-muted small mb-1">Total Cartera</p><h4 class="fw-bold">{{ $sym }}{{ number_format($totals['total'],2) }}</h4></div></div>
    <div class="col-md-3"><div class="stat-card text-center"><p class="text-muted small mb-1">Cobrado</p><h4 class="fw-bold text-success">{{ $sym }}{{ number_format($totals['paid'],2) }}</h4></div></div>
    <div class="col-md-3"><div class="stat-card text-center"><p class="text-muted small mb-1">Saldo Pendiente</p><h4 class="fw-bold text-warning">{{ $sym }}{{ number_format($totals['balance'],2) }}</h4></div></div>
    <div class="col-md-3"><div class="stat-card text-center"><p class="text-muted small mb-1">Vencido</p><h4 class="fw-bold text-danger">{{ $sym }}{{ number_format($totals['overdue'],2) }}</h4></div></div>
</div>
<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Cliente</th><th>Factura</th><th>Emisión</th><th>Vencimiento</th><th>Días</th><th class="text-end">Total</th><th class="text-end">Saldo</th><th>Estado</th></tr></thead>
            <tbody>
                @forelse($receivables as $ar)
                @php
                    $days = now()->diffInDays($ar->due_date, false);
                    $sb=['pending'=>'warning','partial'=>'info','paid'=>'success','overdue'=>'danger'];
                    $sl=['pending'=>'Pendiente','partial'=>'Parcial','paid'=>'Pagada','overdue'=>'Vencida'];
                @endphp
                <tr class="{{ $ar->status==='overdue' ? 'table-danger' : '' }}">
                    <td class="fw-semibold">{{ $ar->customer->name }}</td>
                    <td><a href="{{ route('invoices.show',$ar->invoice) }}">{{ $ar->invoice->invoice_number }}</a></td>
                    <td class="text-muted small">{{ $ar->invoice->issue_date?->format('d/m/Y') }}</td>
                    <td class="{{ $ar->due_date->isPast() && $ar->status!=='paid' ? 'text-danger fw-semibold' : '' }}">{{ $ar->due_date->format('d/m/Y') }}</td>
                    <td class="{{ $days < 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                        {{ $days >= 0 ? $days.' días' : abs($days).' vencido' }}
                    </td>
                    <td class="text-end">{{ $sym }}{{ number_format($ar->total_amount,2) }}</td>
                    <td class="text-end fw-bold {{ $ar->balance > 0 ? 'text-danger' : 'text-success' }}">{{ $sym }}{{ number_format($ar->balance,2) }}</td>
                    <td><span class="badge bg-{{ $sb[$ar->status]??'secondary' }} badge-status">{{ $sl[$ar->status]??$ar->status }}</span></td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Sin cuentas por cobrar</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
