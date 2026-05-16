@extends('layouts.app')
@section('title','Estado de Resultados')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">Reportes</a></li>
    <li class="breadcrumb-item active">Estado de Resultados</li>
@endsection
@section('content')

<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-graph-up-arrow me-2" style="color:#7c3aed"></i>Estado de Resultados</h5>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Imprimir</button>
</div>

<div class="form-card mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Desde</label>
            <input type="date" name="from" class="form-control" value="{{ $from }}">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Hasta</label>
            <input type="date" name="to" class="form-control" value="{{ $to }}">
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Calcular</button>
        </div>
    </form>
</div>

@php $sym = $company->currency_symbol; @endphp

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card text-center border-success border-opacity-50">
            <div class="stat-icon bg-success bg-opacity-10 text-success mx-auto mb-2">
                <i class="bi bi-arrow-up-circle"></i>
            </div>
            <p class="text-muted small mb-1">Total Ingresos</p>
            <h3 class="fw-bold text-success">{{ $sym }}{{ number_format($totalSales,2) }}</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card text-center border-danger border-opacity-50">
            <div class="stat-icon bg-danger bg-opacity-10 text-danger mx-auto mb-2">
                <i class="bi bi-arrow-down-circle"></i>
            </div>
            <p class="text-muted small mb-1">Total Gastos</p>
            <h3 class="fw-bold text-danger">{{ $sym }}{{ number_format($totalExpenses,2) }}</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card text-center {{ $profit >= 0 ? 'border-primary' : 'border-danger' }} border-opacity-50">
            <div class="stat-icon {{ $profit >= 0 ? 'bg-primary bg-opacity-10 text-primary' : 'bg-danger bg-opacity-10 text-danger' }} mx-auto mb-2">
                <i class="bi bi-{{ $profit >= 0 ? 'trophy' : 'exclamation-triangle' }}"></i>
            </div>
            <p class="text-muted small mb-1">{{ $profit >= 0 ? 'Utilidad Neta' : 'Pérdida Neta' }}</p>
            <h3 class="fw-bold {{ $profit >= 0 ? 'text-primary' : 'text-danger' }}">
                {{ $sym }}{{ number_format(abs($profit),2) }}
            </h3>
            @if($totalSales > 0)
            <small class="text-muted">Margen: {{ number_format(($profit/$totalSales)*100,1) }}%</small>
            @endif
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- Ventas por tipo --}}
    <div class="col-md-6">
        <div class="table-card">
            <div class="p-3 border-bottom fw-semibold text-success">
                <i class="bi bi-plus-circle me-2"></i>Ingresos por Tipo de Venta
            </div>
            <table class="table mb-0">
                <thead><tr><th>Tipo</th><th class="text-center">Facturas</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                    @forelse($salesByType as $row)
                    <tr>
                        <td><span class="badge bg-{{ $row->type=='credit'?'info':'secondary' }}">{{ $row->type=='credit'?'Crédito':'Contado' }}</span></td>
                        <td class="text-center">{{ $row->count }}</td>
                        <td class="text-end fw-semibold text-success">{{ $sym }}{{ number_format($row->total,2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">Sin ventas</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="2">TOTAL INGRESOS</td>
                        <td class="text-end text-success">{{ $sym }}{{ number_format($totalSales,2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Gastos por categoría --}}
    <div class="col-md-6">
        <div class="table-card">
            <div class="p-3 border-bottom fw-semibold text-danger">
                <i class="bi bi-dash-circle me-2"></i>Gastos por Categoría
            </div>
            <table class="table mb-0">
                <thead><tr><th>Categoría</th><th class="text-end">Total</th><th class="text-end">%</th></tr></thead>
                <tbody>
                    @forelse($expByCategory as $row)
                    <tr>
                        <td>{{ $row->cat }}</td>
                        <td class="text-end text-danger">{{ $sym }}{{ number_format($row->total,2) }}</td>
                        <td class="text-end text-muted small">{{ $totalExpenses > 0 ? number_format(($row->total/$totalExpenses)*100,1) : 0 }}%</td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">Sin gastos</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td>TOTAL GASTOS</td>
                        <td class="text-end text-danger">{{ $sym }}{{ number_format($totalExpenses,2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
