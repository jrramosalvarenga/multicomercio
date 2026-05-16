@extends('layouts.app')

@section('title', 'Dashboard')

@section('breadcrumb')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">Dashboard</h5>
    <span class="text-muted small">{{ now()->format('d/m/Y') }}</span>
</div>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <p class="text-muted small mb-1">Ventas Hoy</p>
                    <h4 class="fw-bold mb-0">{{ $company->currency_symbol }}{{ number_format($stats['sales_today'], 2) }}</h4>
                </div>
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-cart-check"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <p class="text-muted small mb-1">Ventas del Mes</p>
                    <h4 class="fw-bold mb-0">{{ $company->currency_symbol }}{{ number_format($stats['sales_month'], 2) }}</h4>
                </div>
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-graph-up"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <p class="text-muted small mb-1">Por Cobrar</p>
                    <h4 class="fw-bold mb-0">{{ $company->currency_symbol }}{{ number_format($stats['pending_receivable'], 2) }}</h4>
                </div>
                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-clock-history"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <p class="text-muted small mb-1">Gastos del Mes</p>
                    <h4 class="fw-bold mb-0">{{ $company->currency_symbol }}{{ number_format($stats['expenses_month'], 2) }}</h4>
                </div>
                <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="stat-icon bg-primary bg-opacity-10 text-primary mx-auto mb-2">
                <i class="bi bi-people"></i>
            </div>
            <h3 class="fw-bold">{{ $stats['customers_count'] }}</h3>
            <p class="text-muted small mb-0">Clientes Activos</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="stat-icon bg-success bg-opacity-10 text-success mx-auto mb-2">
                <i class="bi bi-box-seam"></i>
            </div>
            <h3 class="fw-bold">{{ $stats['products_count'] }}</h3>
            <p class="text-muted small mb-0">Productos Activos</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card text-center {{ $stats['low_stock_count'] > 0 ? 'border-warning' : '' }}">
            <div class="stat-icon bg-warning bg-opacity-10 text-warning mx-auto mb-2">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <h3 class="fw-bold text-warning">{{ $stats['low_stock_count'] }}</h3>
            <p class="text-muted small mb-0">Stock Bajo</p>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Recent Invoices -->
    <div class="col-md-6">
        <div class="table-card">
            <div class="d-flex align-items-center justify-content-between p-3 border-bottom">
                <h6 class="fw-semibold mb-0"><i class="bi bi-receipt me-2 text-primary"></i>Últimas Facturas</h6>
                <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-outline-primary">Ver todas</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <tbody>
                        @forelse($recent_invoices as $invoice)
                        <tr>
                            <td>
                                <a href="{{ route('invoices.show', $invoice) }}" class="fw-semibold text-decoration-none">
                                    {{ $invoice->invoice_number ?? '#' . $invoice->id }}
                                </a>
                                <div class="text-muted small">{{ $invoice->customer?->name ?? 'Consumidor Final' }}</div>
                            </td>
                            <td class="text-end">
                                <div class="fw-semibold">{{ $company->currency_symbol }}{{ number_format($invoice->total, 2) }}</div>
                                @php
                                    $badges = ['paid' => 'success', 'issued' => 'primary', 'partial' => 'warning', 'overdue' => 'danger', 'cancelled' => 'secondary', 'draft' => 'secondary'];
                                    $labels = ['paid' => 'Pagada', 'issued' => 'Emitida', 'partial' => 'Parcial', 'overdue' => 'Vencida', 'cancelled' => 'Cancelada', 'draft' => 'Borrador'];
                                @endphp
                                <span class="badge bg-{{ $badges[$invoice->status] ?? 'secondary' }} badge-status">{{ $labels[$invoice->status] ?? $invoice->status }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="2" class="text-center text-muted py-4">Sin facturas recientes</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Low Stock -->
    <div class="col-md-6">
        <div class="table-card">
            <div class="d-flex align-items-center justify-content-between p-3 border-bottom">
                <h6 class="fw-semibold mb-0"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Stock Bajo</h6>
                <a href="{{ route('products.index', ['low_stock' => 1]) }}" class="btn btn-sm btn-outline-warning">Ver todos</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <tbody>
                        @forelse($low_stock_products as $product)
                        <tr>
                            <td>
                                <a href="{{ route('products.show', $product) }}" class="fw-semibold text-decoration-none">{{ $product->name }}</a>
                                <div class="text-muted small">{{ $product->category?->name ?? 'Sin categoría' }}</div>
                            </td>
                            <td class="text-end">
                                <span class="badge bg-danger">{{ $product->stock }} {{ $product->unit }}</span>
                                <div class="text-muted small">Mín: {{ $product->min_stock }}</div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="2" class="text-center text-muted py-4">Sin productos con stock bajo</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Overdue Accounts -->
    @if($overdue_accounts->count() > 0)
    <div class="col-12">
        <div class="table-card border-danger border-opacity-50">
            <div class="d-flex align-items-center justify-content-between p-3 border-bottom">
                <h6 class="fw-semibold mb-0 text-danger"><i class="bi bi-exclamation-circle me-2"></i>Cuentas Vencidas</h6>
                <a href="{{ route('accounts-receivable.index', ['status' => 'overdue']) }}" class="btn btn-sm btn-outline-danger">Ver todas</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Factura</th>
                            <th class="text-end">Saldo</th>
                            <th>Vencimiento</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($overdue_accounts as $ar)
                        <tr>
                            <td>{{ $ar->customer->name }}</td>
                            <td>
                                <a href="{{ route('invoices.show', $ar->invoice) }}">{{ $ar->invoice->invoice_number }}</a>
                            </td>
                            <td class="text-end fw-semibold text-danger">{{ $company->currency_symbol }}{{ number_format($ar->balance, 2) }}</td>
                            <td><span class="text-danger">{{ $ar->due_date->format('d/m/Y') }}</span></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
