<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContactController extends Controller
{
    private function cid(): int { return Auth::user()->company_id; }

    public function index(Request $request)
    {
        $customers = Customer::where('company_id', $this->cid())
            ->where('is_active', true)
            ->when($request->search, fn($q) => $q->where(fn($q2) =>
                $q2->where('name', 'ilike', '%'.$request->search.'%')
                    ->orWhere('phone', 'ilike', '%'.$request->search.'%')
            ))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $company = Auth::user()->company;
        return view('contacts.index', compact('customers', 'company'));
    }

    public function whatsappInvoice(Invoice $invoice)
    {
        if ($invoice->company_id !== $this->cid()) abort(403);
        $invoice->load(['customer', 'items']);
        $company  = Auth::user()->company;

        $phone = $invoice->customer?->phone
            ?? $invoice->customer?->whatsapp
            ?? null;

        // Limpiar número
        if ($phone) {
            $phone = preg_replace('/[^0-9]/', '', $phone);
            if (!str_starts_with($phone, '504')) $phone = '504' . $phone;
        }

        $sym = $company->currency_symbol;
        $msg  = "*{$company->name}*\n";
        $msg .= "─────────────────\n";
        $msg .= "📄 Factura: *{$invoice->invoice_number}*\n";
        $msg .= "📅 Fecha: {$invoice->issue_date?->format('d/m/Y')}\n";
        if ($invoice->isCredit() && $invoice->due_date) {
            $msg .= "⏰ Vence: *{$invoice->due_date->format('d/m/Y')}*\n";
        }
        $msg .= "─────────────────\n";
        foreach ($invoice->items as $item) {
            $msg .= "• {$item->product_name} x{$item->quantity} = {$sym}".number_format($item->subtotal,2)."\n";
        }
        $msg .= "─────────────────\n";
        $msg .= "💰 *TOTAL: {$sym}".number_format($invoice->total,2)."*\n";
        if ($invoice->balance > 0) {
            $msg .= "⚠️ Saldo pendiente: {$sym}".number_format($invoice->balance,2)."\n";
        }
        if ($company->whatsapp) {
            $msg .= "\n📞 Contáctenos: wa.me/{$company->whatsapp}";
        }
        if ($company->invoice_footer) {
            $msg .= "\n\n_{$company->invoice_footer}_";
        }

        $encodedMsg = urlencode($msg);
        $waUrl = $phone
            ? "https://wa.me/{$phone}?text={$encodedMsg}"
            : "https://wa.me/?text={$encodedMsg}";

        return redirect($waUrl);
    }

    public function shareProduct(Product $product)
    {
        if ($product->company_id !== $this->cid()) abort(403);
        $product->load(['primaryImage', 'category']);
        $company = Auth::user()->company;
        return view('contacts.share-product', compact('product', 'company'));
    }

    public function products(Request $request)
    {
        $products = Product::where('company_id', $this->cid())
            ->where('is_active', true)
            ->with(['primaryImage', 'category'])
            ->when($request->search, fn($q) => $q->where('name', 'ilike', '%'.$request->search.'%'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $company = Auth::user()->company;
        return view('contacts.products', compact('products', 'company'));
    }
}
