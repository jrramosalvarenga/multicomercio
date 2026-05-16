@extends('layouts.app')
@section('title', 'Movimientos de Inventario')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('inventory.index') }}">Inventario</a></li>
    <li class="breadcrumb-item active">Movimientos</li>
@endsection

@section('content')

<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0">
        <i class="bi bi-arrow-left-right me-2 text-primary"></i>Movimientos de Inventario
    </h5>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-printer me-1"></i>Imprimir
    </button>
</div>

{{-- Filtros --}}
<div class="form-card mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Producto</label>
            <select name="product_id" class="form-select select2">
                <option value="">Todos los productos</option>
                @foreach($products as $p)
                <option value="{{ $p->id }}" {{ request('product_id') == $p->id ? 'selected':'' }}>
                    {{ $p->name }}{{ $p->sku ? ' — '.$p->sku : '' }}
                </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Tipo</label>
            <select name="type" class="form-select">
                <option value="">Todos</option>
                <option value="in"         {{ request('type')=='in'         ? 'selected':'' }}>Entrada</option>
                <option value="out"        {{ request('type')=='out'        ? 'selected':'' }}>Salida</option>
                <option value="adjustment" {{ request('type')=='adjustment' ? 'selected':'' }}>Ajuste</option>
                <option value="return"     {{ request('type')=='return'     ? 'selected':'' }}>Devolución</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Desde</label>
            <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Hasta</label>
            <input type="date" name="date_to"   class="form-control" value="{{ request('date_to') }}">
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-primary flex-fill">
                <i class="bi bi-search me-1"></i>Filtrar
            </button>
            <a href="{{ route('inventory.movements') }}" class="btn btn-outline-secondary">
                <i class="bi bi-x"></i>
            </a>
        </div>
    </form>
</div>

{{-- Tabla de movimientos --}}
<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Fecha / Hora</th>
                    <th>Producto</th>
                    <th class="text-center">Tipo</th>
                    <th class="text-center">Cantidad</th>
                    <th class="text-end">Costo Unit.</th>
                    <th>Referencia</th>
                    <th>Notas</th>
                    <th>Usuario</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $typeConfig = [
                        'in'         => ['success', 'bi-arrow-down-circle', 'Entrada',     '+'],
                        'out'        => ['danger',  'bi-arrow-up-circle',   'Salida',      '-'],
                        'adjustment' => ['warning', 'bi-pencil-square',     'Ajuste',      '='],
                        'return'     => ['info',    'bi-arrow-return-left', 'Devolución',  '+'],
                    ];
                    $sym = $company->currency_symbol;
                @endphp
                @forelse($movements as $mov)
                @php [$color, $icon, $label, $sign] = $typeConfig[$mov->type] ?? ['secondary','bi-dash','—','?']; @endphp
                <tr>
                    <td class="text-muted small">
                        <div>{{ $mov->created_at->format('d/m/Y') }}</div>
                        <div style="font-size:.7rem">{{ $mov->created_at->format('H:i') }}</div>
                    </td>
                    <td>
                        <a href="{{ route('products.show', $mov->product) }}"
                           class="fw-semibold text-decoration-none">
                            {{ $mov->product->name }}
                        </a>
                        @if($mov->product->sku)
                            <div class="text-muted" style="font-size:.7rem">{{ $mov->product->sku }}</div>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="badge bg-{{ $color }} d-inline-flex align-items-center gap-1 px-2">
                            <i class="bi {{ $icon }}"></i>{{ $label }}
                        </span>
                    </td>
                    <td class="text-center fw-bold {{ $color === 'danger' ? 'text-danger' : ($color === 'success' || $color === 'info' ? 'text-success' : '') }}">
                        {{ $sign }}{{ number_format(abs($mov->quantity), 3) }}
                    </td>
                    <td class="text-end text-muted small">
                        {{ $sym }}{{ number_format($mov->cost, 2) }}
                    </td>
                    <td class="text-muted small">{{ $mov->reference ?? '—' }}</td>
                    <td class="text-muted small">{{ $mov->notes ?? '—' }}</td>
                    <td class="text-muted small">{{ $mov->user?->name ?? 'Sistema' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-5">
                        <i class="bi bi-inbox" style="font-size:2rem"></i>
                        <p class="mt-2 mb-0">No se encontraron movimientos</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($movements->hasPages())
    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top">
        <small class="text-muted">
            {{ $movements->firstItem() }}–{{ $movements->lastItem() }}
            de {{ $movements->total() }} movimientos
        </small>
        {{ $movements->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
