@extends('layouts.app')
@section('title','Compartir Productos')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('contacts.index') }}">Contactos</a></li>
    <li class="breadcrumb-item active">Compartir Productos</li>
@endsection
@section('content')

<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-share me-2 text-primary"></i>Compartir Productos en Redes Sociales</h5>
</div>

<div class="form-card mb-3">
    <form method="GET" class="row g-2">
        <div class="col-md-6">
            <input type="text" name="search" class="form-control" placeholder="Buscar producto..."
                   value="{{ request('search') }}">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
        </div>
    </form>
</div>

<div class="row g-3">
    @forelse($products as $product)
    @php
        $sym   = $company->currency_symbol;
        $price = $product->final_price;
        $offer = $product->active_offer;
        $productUrl = url('/');   // URL base del sistema

        // Mensaje WhatsApp
        $waMsg  = "🛍️ *{$product->name}*\n";
        $waMsg .= "─────────────────\n";
        if ($offer) {
            $waMsg .= "💥 ¡OFERTA ESPECIAL!\n";
            $waMsg .= "~~{$sym}".number_format($product->price,2)."~~ → *{$sym}".number_format($price,2)."*\n";
        } else {
            $waMsg .= "💰 Precio: *{$sym}".number_format($price,2)."*\n";
        }
        if ($product->description) $waMsg .= "\n{$product->description}\n";
        $waMsg .= "\n📞 *{$company->name}*";
        if ($company->phone)     $waMsg .= "\nTel: {$company->phone}";
        if ($company->whatsapp)  $waMsg .= "\nWhatsApp: wa.me/{$company->whatsapp}";
        if ($company->address)   $waMsg .= "\n📍 {$company->address}";

        $waUrl = 'https://wa.me/?text='.urlencode($waMsg);

        // Facebook
        $fbUrl = 'https://www.facebook.com/sharer/sharer.php?u='.urlencode($productUrl);

        // Mensaje Instagram (copiar texto)
        $igMsg = "🛍️ {$product->name} | {$sym}".number_format($price,2)." | {$company->name}";
        if ($company->instagram) $igMsg .= " @{$company->instagram}";
    @endphp
    <div class="col-md-4 col-lg-3">
        <div class="form-card h-100">
            {{-- Imagen del producto --}}
            <div class="mb-3 text-center">
                @if($product->primaryImage)
                    <img src="{{ asset('storage/'.$product->primaryImage->path) }}" alt="{{ $product->name }}"
                         class="rounded" style="width:100%;height:140px;object-fit:cover">
                @else
                    <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height:140px">
                        <i class="bi bi-box text-muted" style="font-size:2.5rem"></i>
                    </div>
                @endif
            </div>

            <h6 class="fw-bold mb-1">{{ Str::limit($product->name, 35) }}</h6>

            @if($offer)
                <div class="text-muted text-decoration-line-through small">{{ $sym }}{{ number_format($product->price,2) }}</div>
                <div class="text-danger fw-bold">{{ $sym }}{{ number_format($price,2) }}
                    <span class="badge bg-danger ms-1">
                        -{{ $offer->discount_type==='percentage' ? $offer->discount_value.'%' : $sym.$offer->discount_value }}
                    </span>
                </div>
            @else
                <div class="fw-bold text-primary">{{ $sym }}{{ number_format($price,2) }}</div>
            @endif

            @if($product->description)
                <p class="text-muted small mt-1 mb-2">{{ Str::limit($product->description, 60) }}</p>
            @endif

            {{-- Botones de compartir --}}
            <div class="d-flex flex-column gap-1 mt-2">
                <a href="{{ $waUrl }}" target="_blank" class="btn btn-success btn-sm">
                    <i class="bi bi-whatsapp me-1"></i>Compartir por WhatsApp
                </a>

                <a href="{{ $fbUrl }}" target="_blank" class="btn btn-primary btn-sm">
                    <i class="bi bi-facebook me-1"></i>Compartir en Facebook
                </a>

                <button class="btn btn-outline-dark btn-sm"
                        onclick="copyText('{{ addslashes($igMsg) }}', this)"
                        title="Copiar texto para Instagram">
                    <i class="bi bi-instagram me-1"></i>Copiar para Instagram
                </button>

                <button class="btn btn-outline-secondary btn-sm"
                        onclick="copyWaMsg('{{ addslashes($waMsg) }}', this)">
                    <i class="bi bi-clipboard me-1"></i>Copiar mensaje
                </button>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12"><div class="form-card text-center text-muted py-5">
        <i class="bi bi-box" style="font-size:3rem"></i>
        <p class="mt-2">No se encontraron productos</p>
    </div></div>
    @endforelse
</div>

@if($products->hasPages())
<div class="d-flex justify-content-center mt-4">{{ $products->links('pagination::bootstrap-5') }}</div>
@endif

{{-- Toast de confirmación --}}
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="copyToast" class="toast align-items-center text-white bg-success border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body">
                <i class="bi bi-check-circle me-2"></i><span id="toastMsg">Copiado al portapapeles</span>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function copyText(text, btn) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Texto copiado para Instagram ✓');
    }).catch(() => {
        prompt('Copia este texto:', text);
    });
}

function copyWaMsg(text, btn) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Mensaje copiado ✓');
    }).catch(() => {
        prompt('Copia este texto:', text);
    });
}

function showToast(msg) {
    document.getElementById('toastMsg').textContent = msg;
    const toast = new bootstrap.Toast(document.getElementById('copyToast'), { delay: 2500 });
    toast.show();
}
</script>
@endpush
