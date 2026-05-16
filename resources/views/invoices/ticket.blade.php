<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket #{{ $invoice->invoice_number }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            background: #fff;
            width: 80mm;           /* ancho estándar impresora 80mm */
            max-width: 80mm;
            margin: 0 auto;
            padding: 4mm;
            color: #000;
        }

        /* ── Encabezado del comercio ── */
        .header {
            text-align: center;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px dashed #000;
        }

        .logo-area {
            margin-bottom: 4px;
        }

        .logo-area img {
            max-width: 50mm;
            max-height: 20mm;
            object-fit: contain;
        }

        .logo-placeholder {
            font-size: 28px;
            margin-bottom: 2px;
        }

        .business-name {
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 16px;
            font-weight: bold;
            font-style: italic;
            letter-spacing: 1px;
            text-transform: uppercase;
            line-height: 1.2;
            margin: 4px 0;
        }

        .business-info {
            font-size: 10px;
            line-height: 1.6;
            color: #333;
        }

        /* ── Datos de factura ── */
        .invoice-meta {
            margin: 6px 0;
            padding: 6px 0;
            border-bottom: 1px dashed #000;
            font-size: 11px;
        }

        .invoice-meta .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
        }

        .invoice-meta .label { color: #555; }
        .invoice-meta .value { font-weight: bold; }

        .invoice-number {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            padding: 4px 0;
            letter-spacing: 1px;
        }

        /* ── Tabla de productos ── */
        .items-section {
            margin: 6px 0;
        }

        .items-header {
            display: flex;
            font-size: 10px;
            font-weight: bold;
            border-bottom: 1px solid #000;
            padding-bottom: 2px;
            margin-bottom: 4px;
        }

        .col-desc  { flex: 1; }
        .col-qty   { width: 28px; text-align: center; }
        .col-price { width: 40px; text-align: right; }
        .col-sub   { width: 50px; text-align: right; }

        .item-row {
            margin-bottom: 3px;
            font-size: 11px;
        }

        .item-name {
            font-weight: bold;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 46mm;
        }

        .item-detail {
            display: flex;
        }

        /* ── Totales ── */
        .totals {
            border-top: 1px dashed #000;
            margin-top: 6px;
            padding-top: 6px;
            font-size: 11px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
        }

        .total-row.grand {
            font-size: 15px;
            font-weight: bold;
            border-top: 1px solid #000;
            margin-top: 4px;
            padding-top: 4px;
        }

        .total-row.paid { color: #1a7a1a; }
        .total-row.balance { color: #cc0000; }

        /* ── Pago ── */
        .payment-section {
            border-top: 1px dashed #000;
            margin-top: 6px;
            padding-top: 6px;
            font-size: 11px;
        }

        /* ── Tipo de factura ── */
        .type-badge {
            display: inline-block;
            border: 1px solid #000;
            padding: 1px 6px;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        /* ── Cliente ── */
        .customer-section {
            font-size: 10px;
            padding: 4px 0;
            border-bottom: 1px dashed #000;
            margin-bottom: 4px;
        }

        /* ── Pie de página ── */
        .footer {
            text-align: center;
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1px dashed #000;
            font-size: 10px;
            line-height: 1.8;
        }

        .footer .thanks {
            font-size: 13px;
            font-weight: bold;
            font-style: italic;
        }

        .barcode-area {
            text-align: center;
            margin-top: 6px;
            font-size: 9px;
            letter-spacing: 3px;
        }

        /* Ocultar todo lo que no sea el ticket al imprimir */
        @media print {
            html, body { width: 80mm; }
            @page { margin: 0; size: 80mm auto; }
        }
    </style>
</head>
<body>

{{-- ══ ENCABEZADO ══ --}}
<div class="header">
    <div class="logo-area">
        @if($company->logo)
            <img src="{{ public_path('storage/' . $company->logo) }}" alt="Logo">
        @else
            <div class="logo-placeholder">🛍️</div>
        @endif
    </div>

    <div class="business-name">{{ $company->name }}</div>

    <div class="business-info">
        @if($company->ruc)
            RTN: {{ $company->ruc }}<br>
        @endif
        @if($company->address)
            📍 {{ $company->address }}<br>
        @endif
        @if($company->phone)
            📞 {{ $company->phone }}<br>
        @endif
        @if($company->whatsapp)
            📱 wa.me/{{ $company->whatsapp }}<br>
        @endif
        @if($company->email)
            ✉️ {{ $company->email }}
        @endif
    </div>
</div>

{{-- ══ NÚMERO Y TIPO ══ --}}
<div style="text-align:center; margin-bottom:4px;">
    <div class="invoice-number">{{ $invoice->invoice_number }}</div>
    <span class="type-badge">{{ $invoice->isCredit() ? 'CRÉDITO' : 'CONTADO' }}</span>
</div>

{{-- ══ DATOS DE FACTURA ══ --}}
<div class="invoice-meta">
    <div class="row">
        <span class="label">Fecha:</span>
        <span class="value">{{ $invoice->issue_date?->format('d/m/Y H:i') }}</span>
    </div>
    @if($invoice->isCredit() && $invoice->due_date)
    <div class="row">
        <span class="label">Vence:</span>
        <span class="value" style="color:#cc0000">{{ $invoice->due_date->format('d/m/Y') }}</span>
    </div>
    @endif
    <div class="row">
        <span class="label">Cajero:</span>
        <span class="value">{{ $invoice->user?->name ?? 'Sistema' }}</span>
    </div>
</div>

{{-- ══ CLIENTE ══ --}}
@if($invoice->customer)
<div class="customer-section">
    <strong>Cliente:</strong> {{ $invoice->customer->name }}<br>
    @if($invoice->customer->document_number)
        <strong>{{ strtoupper($invoice->customer->document_type) }}:</strong> {{ $invoice->customer->document_number }}<br>
    @endif
    @if($invoice->customer->phone)
        <strong>Tel:</strong> {{ $invoice->customer->phone }}
    @endif
</div>
@else
<div class="customer-section">
    <strong>Cliente:</strong> Consumidor Final
</div>
@endif

{{-- ══ PRODUCTOS ══ --}}
<div class="items-section">
    <div class="items-header">
        <span class="col-desc">Descripción</span>
        <span class="col-qty">Cant</span>
        <span class="col-price">P.U.</span>
        <span class="col-sub">Total</span>
    </div>

    @foreach($invoice->items as $item)
    <div class="item-row">
        <div class="item-name">{{ $item->product_name }}</div>
        <div class="item-detail">
            <span class="col-desc">
                @if($item->discount > 0)
                    <small>Desc: {{ $item->discount }}%</small>
                @endif
                @if($item->tax_rate > 0)
                    <small> IVA:{{ $item->tax_rate }}%</small>
                @endif
            </span>
            <span class="col-qty">{{ number_format($item->quantity, 0) }}</span>
            <span class="col-price">{{ number_format($item->unit_price, 2) }}</span>
            <span class="col-sub">{{ number_format($item->subtotal, 2) }}</span>
        </div>
    </div>
    @endforeach
</div>

{{-- ══ TOTALES ══ --}}
<div class="totals">
    <div class="total-row">
        <span>Subtotal:</span>
        <span>{{ $company->currency_symbol }}{{ number_format($invoice->subtotal, 2) }}</span>
    </div>
    @if($invoice->discount_amount > 0)
    <div class="total-row">
        <span>Descuento:</span>
        <span>-{{ $company->currency_symbol }}{{ number_format($invoice->discount_amount, 2) }}</span>
    </div>
    @endif
    @if($invoice->tax_amount > 0)
    <div class="total-row">
        <span>Impuestos (IVA):</span>
        <span>{{ $company->currency_symbol }}{{ number_format($invoice->tax_amount, 2) }}</span>
    </div>
    @endif
    <div class="total-row grand">
        <span>TOTAL:</span>
        <span>{{ $company->currency_symbol }}{{ number_format($invoice->total, 2) }}</span>
    </div>
    @if($invoice->paid_amount > 0)
    <div class="total-row paid">
        <span>Pagado:</span>
        <span>{{ $company->currency_symbol }}{{ number_format($invoice->paid_amount, 2) }}</span>
    </div>
    @endif
    @if($invoice->balance > 0)
    <div class="total-row balance">
        <span>Saldo pendiente:</span>
        <span>{{ $company->currency_symbol }}{{ number_format($invoice->balance, 2) }}</span>
    </div>
    @endif
</div>

{{-- ══ PAGOS ══ --}}
@if($invoice->payments->count() > 0)
<div class="payment-section">
    <strong>Forma de pago:</strong><br>
    @foreach($invoice->payments as $pay)
        {{ ucfirst($pay->method) }}: {{ $company->currency_symbol }}{{ number_format($pay->amount, 2) }}<br>
    @endforeach
    @php
        $change = $invoice->payments->sum('amount') - $invoice->total;
    @endphp
    @if($change > 0)
        <strong>Cambio: {{ $company->currency_symbol }}{{ number_format($change, 2) }}</strong>
    @endif
</div>
@endif

{{-- ══ PIE ══ --}}
<div class="footer">
    <div class="thanks">¡Gracias por su compra!</div>
    <br>
    @if($invoice->isCredit())
        ⚠️ Factura al crédito<br>
        Vence: {{ $invoice->due_date?->format('d/m/Y') }}<br><br>
    @endif
    @if($company->invoice_footer)
        {{ $company->invoice_footer }}<br>
    @else
        Este documento es comprobante de venta.<br>
        Conserve su recibo.
    @endif
    <div class="barcode-area">
        {{ $invoice->invoice_number }}
    </div>
</div>

<script>window.onload = function() { window.print(); }</script>
</body>
</html>
