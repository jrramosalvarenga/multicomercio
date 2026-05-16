@extends('layouts.app')
@section('title','Reporte de Gastos')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">Reportes</a></li>
    <li class="breadcrumb-item active">Gastos</li>
@endsection
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-cash-stack me-2 text-danger"></i>Reporte de Gastos</h5>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Imprimir</button>
</div>
<div class="form-card mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small fw-semibold">Desde</label><input type="date" name="from" class="form-control" value="{{ $from }}"></div>
        <div class="col-md-4"><label class="form-label small fw-semibold">Hasta</label><input type="date" name="to" class="form-control" value="{{ $to }}"></div>
        <div class="col-md-4"><button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Generar</button></div>
    </form>
</div>
@php $sym = $company->currency_symbol; $total = $expenses->sum('amount'); $maxCat = $byCategory->max('total') ?: 1; @endphp

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="stat-card text-center"><p class="text-muted small mb-1">Total Gastos</p><h3 class="fw-bold text-danger">{{ $sym }}{{ number_format($total,2) }}</h3></div></div>
    <div class="col-md-4"><div class="stat-card text-center"><p class="text-muted small mb-1">Cantidad de Registros</p><h3 class="fw-bold">{{ $expenses->count() }}</h3></div></div>
    <div class="col-md-4"><div class="stat-card text-center"><p class="text-muted small mb-1">Promedio por Gasto</p><h3 class="fw-bold">{{ $sym }}{{ $expenses->count() ? number_format($total/$expenses->count(),2) : '0.00' }}</h3></div></div>
</div>

<div class="row g-3">
    <div class="col-md-5">
        <div class="table-card">
            <div class="p-3 border-bottom fw-semibold">Por Categoría</div>
            <table class="table mb-0">
                <thead><tr><th>Categoría</th><th class="text-end">Total</th><th style="width:100px">%</th></tr></thead>
                <tbody>
                    @foreach($byCategory as $cat)
                    <tr>
                        <td>{{ $cat['name'] }}</td>
                        <td class="text-end text-danger fw-semibold">{{ $sym }}{{ number_format($cat['total'],2) }}</td>
                        <td>
                            <div class="progress" style="height:6px"><div class="progress-bar bg-danger" style="width:{{ ($cat['total']/$maxCat)*100 }}%"></div></div>
                            <small class="text-muted">{{ $total > 0 ? number_format(($cat['total']/$total)*100,1) : 0 }}%</small>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="fw-bold table-light"><tr><td>TOTAL</td><td class="text-end text-danger">{{ $sym }}{{ number_format($total,2) }}</td><td></td></tr></tfoot>
            </table>
        </div>
    </div>
    <div class="col-md-7">
        <div class="table-card">
            <div class="p-3 border-bottom fw-semibold">Detalle de Gastos</div>
            <div class="table-responsive" style="max-height:400px;overflow-y:auto">
                <table class="table table-hover table-sm">
                    <thead><tr><th>Fecha</th><th>Descripción</th><th>Categoría</th><th class="text-end">Monto</th></tr></thead>
                    <tbody>
                        @forelse($expenses as $exp)
                        <tr>
                            <td class="text-muted small">{{ $exp->date->format('d/m/Y') }}</td>
                            <td>{{ $exp->description }}</td>
                            <td class="text-muted small">{{ $exp->category?->name ?? '-' }}</td>
                            <td class="text-end text-danger fw-semibold">{{ $sym }}{{ number_format($exp->amount,2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Sin gastos en el período</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
