@extends('layouts.app')
@section('title','Reporte de Ventas')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">Reportes</a></li>
    <li class="breadcrumb-item active">Ventas</li>
@endsection
@section('content')

<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-receipt me-2 text-primary"></i>Reporte de Ventas</h5>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-printer me-1"></i>Imprimir
    </button>
</div>

{{-- Filtros --}}
<div class="form-card mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Desde</label>
            <input type="date" name="from" class="form-control" value="{{ $from }}">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Hasta</label>
            <input type="date" name="to" class="form-control" value="{{ $to }}">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Agrupar por</label>
            <select name="group_by" class="form-select">
                <option value="day"   {{ $groupBy=='day'   ? 'selected':'' }}>Día</option>
                <option value="week"  {{ $groupBy=='week'  ? 'selected':'' }}>Semana</option>
                <option value="month" {{ $groupBy=='month' ? 'selected':'' }}>Mes</option>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-search me-1"></i>Generar
            </button>
        </div>
    </form>
</div>

{{-- Totales --}}
<div class="row g-3 mb-4">
    @php $sym = $company->currency_symbol; @endphp
    <div class="col-6 col-md-3">
        <div class="stat-card text-center">
            <p class="text-muted small mb-1">Facturas</p>
            <h4 class="fw-bold text-primary">{{ $totals['count'] }}</h4>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card text-center">
            <p class="text-muted small mb-1">Total Ventas</p>
            <h4 class="fw-bold">{{ $sym }}{{ number_format($totals['total'],2) }}</h4>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card text-center">
            <p class="text-muted small mb-1">ISV Cobrado</p>
            <h4 class="fw-bold text-warning">{{ $sym }}{{ number_format($totals['tax'],2) }}</h4>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card text-center">
            <p class="text-muted small mb-1">Saldo Pendiente</p>
            <h4 class="fw-bold text-danger">{{ $sym }}{{ number_format($totals['balance'],2) }}</h4>
        </div>
    </div>
</div>

{{-- Gráfico de barras simple --}}
@if($grouped->count() > 0)
<div class="form-card mb-4">
    <h6 class="fw-semibold mb-3">Ventas por Período</h6>
    @php $maxVal = $grouped->max('total') ?: 1; @endphp
    <div class="d-flex align-items-end gap-1" style="height:120px">
        @foreach($grouped as $row)
        <div class="flex-fill d-flex flex-column align-items-center">
            <div class="bg-primary rounded-top"
                 style="width:100%;height:{{ max(4, ($row->total / $maxVal) * 100) }}px"
                 title="{{ $row->period }}: {{ $sym }}{{ number_format($row->total,2) }}">
            </div>
            <div class="text-muted" style="font-size:0.6rem;writing-mode:vertical-rl;transform:rotate(180deg);margin-top:2px">
                {{ Str::limit($row->period, 8, '') }}
            </div>
        </div>
        @endforeach
    </div>
    <div class="d-flex justify-content-between text-muted small mt-1">
        <span>{{ $grouped->first()?->period }}</span>
        <span>{{ $grouped->last()?->period }}</span>
    </div>
</div>
@endif

{{-- Tabla de facturas --}}
<div class="table-card">
    <div class="p-3 border-bottom fw-semibold">Detalle de Facturas</div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>N° Factura</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Tipo</th>
                    <th class="text-end">Subtotal</th>
                    <th class="text-end">ISV</th>
                    <th class="text-end">Total</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                @php $sb=['paid'=>'success','issued'=>'primary','partial'=>'warning','overdue'=>'danger','cancelled'=>'secondary']; @endphp
                <tr>
                    <td><a href="{{ route('invoices.show',$inv) }}">{{ $inv->invoice_number }}</a></td>
                    <td>{{ $inv->issue_date?->format('d/m/Y') }}</td>
                    <td>{{ $inv->customer?->name ?? 'Consumidor Final' }}</td>
                    <td><span class="badge bg-{{ $inv->isCredit()?'info':'secondary' }} badge-status">{{ $inv->isCredit()?'Crédito':'Contado' }}</span></td>
                    <td class="text-end">{{ $sym }}{{ number_format($inv->subtotal,2) }}</td>
                    <td class="text-end">{{ $sym }}{{ number_format($inv->tax_amount,2) }}</td>
                    <td class="text-end fw-semibold">{{ $sym }}{{ number_format($inv->total,2) }}</td>
                    <td><span class="badge bg-{{ $sb[$inv->status]??'secondary' }} badge-status">{{ $inv->status }}</span></td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Sin ventas en el período</td></tr>
                @endforelse
            </tbody>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="4">TOTALES</td>
                    <td class="text-end">{{ $sym }}{{ number_format($totals['total'] - $totals['tax'],2) }}</td>
                    <td class="text-end">{{ $sym }}{{ number_format($totals['tax'],2) }}</td>
                    <td class="text-end">{{ $sym }}{{ number_format($totals['total'],2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
