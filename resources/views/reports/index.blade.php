@extends('layouts.app')
@section('title', 'Reportes')
@section('breadcrumb')
    <li class="breadcrumb-item active">Reportes</li>
@endsection
@section('content')

<h5 class="fw-bold mb-4"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Centro de Reportes</h5>

<div class="row g-3">
    <div class="col-md-4">
        <a href="{{ route('reports.sales') }}" class="text-decoration-none">
            <div class="stat-card h-100" style="border-left:4px solid #2563eb">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-receipt"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Reporte de Ventas</h6>
                        <p class="text-muted small mb-0">Ventas por período, tipo y cliente</p>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ route('reports.products') }}" class="text-decoration-none">
            <div class="stat-card h-100" style="border-left:4px solid #16a34a">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Productos Más Vendidos</h6>
                        <p class="text-muted small mb-0">Ranking de productos por ventas</p>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ route('reports.expenses') }}" class="text-decoration-none">
            <div class="stat-card h-100" style="border-left:4px solid #dc2626">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Reporte de Gastos</h6>
                        <p class="text-muted small mb-0">Gastos por categoría y período</p>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ route('reports.profit-loss') }}" class="text-decoration-none">
            <div class="stat-card h-100" style="border-left:4px solid #7c3aed">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-purple bg-opacity-10" style="background:#f3e8ff;color:#7c3aed">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Estado de Resultados</h6>
                        <p class="text-muted small mb-0">Ingresos vs Gastos — Utilidad</p>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ route('reports.receivables') }}" class="text-decoration-none">
            <div class="stat-card h-100" style="border-left:4px solid #d97706">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Antigüedad de Cartera</h6>
                        <p class="text-muted small mb-0">Cuentas por cobrar y vencidas</p>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>
@endsection
