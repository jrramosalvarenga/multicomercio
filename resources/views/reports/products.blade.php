@extends('layouts.app')
@section('title','Productos Más Vendidos')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">Reportes</a></li>
    <li class="breadcrumb-item active">Productos Vendidos</li>
@endsection
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-box-seam me-2 text-success"></i>Productos Más Vendidos</h5>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Imprimir</button>
</div>
<div class="form-card mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small fw-semibold">Desde</label><input type="date" name="from" class="form-control" value="{{ $from }}"></div>
        <div class="col-md-4"><label class="form-label small fw-semibold">Hasta</label><input type="date" name="to" class="form-control" value="{{ $to }}"></div>
        <div class="col-md-4"><button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Generar</button></div>
    </form>
</div>
@php $sym = $company->currency_symbol; $maxSold = $items->max('total_sold') ?: 1; @endphp
<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>#</th><th>Producto</th><th class="text-center">Cant. Vendida</th><th class="text-center">En Facturas</th><th class="text-end">Total Vendido</th><th style="width:150px">Participación</th></tr></thead>
            <tbody>
                @forelse($items as $i => $item)
                <tr>
                    <td class="text-muted">{{ $i+1 }}</td>
                    <td class="fw-semibold">{{ $item->product_name }}</td>
                    <td class="text-center">{{ number_format($item->qty_sold,2) }}</td>
                    <td class="text-center">{{ $item->invoice_count }}</td>
                    <td class="text-end fw-bold text-success">{{ $sym }}{{ number_format($item->total_sold,2) }}</td>
                    <td>
                        <div class="progress" style="height:8px">
                            <div class="progress-bar bg-success" style="width:{{ ($item->total_sold/$maxSold)*100 }}%"></div>
                        </div>
                        <small class="text-muted">{{ $items->sum('total_sold') > 0 ? number_format(($item->total_sold/$items->sum('total_sold'))*100,1) : 0 }}%</small>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Sin ventas en el período</td></tr>
                @endforelse
            </tbody>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="4">TOTAL</td>
                    <td class="text-end text-success">{{ $sym }}{{ number_format($items->sum('total_sold'),2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
