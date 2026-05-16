<?php

namespace App\Http\Controllers;

use App\Models\AccountReceivable;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    private function companyId(): int { return Auth::user()->company_id; }

    public function index(Request $request)
    {
        $query = Invoice::where('company_id', $this->companyId())
            ->with(['customer', 'user'])
            ->when($request->search, fn($q) => $q->where(fn($q2) =>
                $q2->where('invoice_number', 'ilike', '%' . $request->search . '%')
                    ->orWhereHas('customer', fn($c) => $c->where('name', 'ilike', '%' . $request->search . '%'))
            ))
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->date_from, fn($q) => $q->whereDate('issue_date', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('issue_date', '<=', $request->date_to));

        $invoices = $query->latest()->paginate(20)->withQueryString();

        $totals = Invoice::where('company_id', $this->companyId())
            ->where('status', '!=', 'cancelled')
            ->selectRaw('SUM(total) as total_amount, SUM(paid_amount) as total_paid, SUM(balance) as total_balance')
            ->first();

        return view('invoices.index', compact('invoices', 'totals'));
    }

    public function create()
    {
        $customers = Customer::where('company_id', $this->companyId())->where('is_active', true)->get();
        $products = Product::where('company_id', $this->companyId())->where('is_active', true)->get();
        return view('invoices.create', compact('customers', 'products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'type' => 'required|in:cash,credit',
            'issue_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:issue_date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0|max:100',
        ]);

        $invoice = DB::transaction(function () use ($request) {
            $invoice = Invoice::create([
                'company_id' => $this->companyId(),
                'customer_id' => $request->customer_id,
                'user_id' => Auth::id(),
                'type' => $request->type,
                'status' => 'issued',
                'issue_date' => $request->issue_date,
                'due_date' => $request->type === 'credit' ? $request->due_date : $request->issue_date,
                'notes' => $request->notes,
            ]);

            $invoice->invoice_number = $this->generateInvoiceNumber();
            $subtotal = 0;
            $tax = 0;
            $discount = 0;

            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);
                $qty = $item['quantity'];
                $price = $item['unit_price'];
                $disc = ($item['discount'] ?? 0) / 100;
                $taxRate = $product->tax_rate / 100;

                $lineBase = $qty * $price * (1 - $disc);
                $lineTax = $lineBase * $taxRate;
                $lineSubtotal = $lineBase + $lineTax;

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'discount' => $item['discount'] ?? 0,
                    'tax_rate' => $product->tax_rate,
                    'subtotal' => $lineSubtotal,
                ]);

                $subtotal += $lineBase;
                $tax += $lineTax;
                $discount += $qty * $price * $disc;

                if ($product->track_inventory) {
                    $product->decrement('stock', $qty);
                    InventoryMovement::create([
                        'company_id' => $this->companyId(),
                        'product_id' => $product->id,
                        'user_id' => Auth::id(),
                        'type' => 'out',
                        'quantity' => $qty,
                        'cost' => $product->cost,
                        'reference' => $invoice->invoice_number,
                    ]);
                }
            }

            $total = $subtotal + $tax;
            $invoice->update([
                'subtotal' => $subtotal,
                'tax_amount' => $tax,
                'discount_amount' => $discount,
                'total' => $total,
                'balance' => $total,
            ]);

            if ($request->type === 'credit' && $request->customer_id) {
                AccountReceivable::create([
                    'company_id' => $this->companyId(),
                    'customer_id' => $request->customer_id,
                    'invoice_id' => $invoice->id,
                    'total_amount' => $total,
                    'paid_amount' => 0,
                    'balance' => $total,
                    'due_date' => $request->due_date,
                    'status' => 'pending',
                ]);
            }

            if ($request->type === 'cash' && $request->filled('payment_amount')) {
                Payment::create([
                    'invoice_id' => $invoice->id,
                    'user_id' => Auth::id(),
                    'amount' => min($request->payment_amount, $total),
                    'method' => $request->payment_method ?? 'cash',
                    'payment_date' => $request->issue_date,
                ]);
                $invoice->updateBalances();
            }

            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice)->with('success', 'Factura creada: ' . $invoice->invoice_number);
    }

    public function show(Invoice $invoice)
    {
        $this->authorizeCompany($invoice);
        $invoice->load(['customer', 'user', 'items.product', 'payments', 'returns.items']);
        return view('invoices.show', compact('invoice'));
    }

    public function cancel(Invoice $invoice)
    {
        $this->authorizeCompany($invoice);

        if ($invoice->isCancelled()) {
            return back()->with('error', 'La factura ya está cancelada.');
        }

        DB::transaction(function () use ($invoice) {
            foreach ($invoice->items as $item) {
                if ($item->product && $item->product->track_inventory) {
                    $item->product->increment('stock', $item->quantity);
                    InventoryMovement::create([
                        'company_id' => $this->companyId(),
                        'product_id' => $item->product_id,
                        'user_id' => Auth::id(),
                        'type' => 'in',
                        'quantity' => $item->quantity,
                        'cost' => $item->product->cost,
                        'reference' => 'Cancelación ' . $invoice->invoice_number,
                    ]);
                }
            }

            $invoice->accountReceivable?->delete();
            $invoice->update(['status' => 'cancelled']);
        });

        return redirect()->route('invoices.show', $invoice)->with('success', 'Factura cancelada.');
    }

    public function addPayment(Request $request, Invoice $invoice)
    {
        $this->authorizeCompany($invoice);
        $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . $invoice->balance,
            'method' => 'required|in:cash,card,transfer,check,other',
            'payment_date' => 'required|date',
            'reference' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $invoice) {
            Payment::create([
                'invoice_id' => $invoice->id,
                'user_id' => Auth::id(),
                'amount' => $request->amount,
                'method' => $request->method,
                'payment_date' => $request->payment_date,
                'reference' => $request->reference,
                'notes' => $request->notes,
            ]);

            $invoice->updateBalances();

            if ($invoice->accountReceivable) {
                $invoice->accountReceivable->updateBalance();
            }
        });

        return back()->with('success', 'Pago registrado correctamente.');
    }

    public function ticket(Invoice $invoice)
    {
        $this->authorizeCompany($invoice);
        $invoice->load(['customer', 'user', 'items', 'payments']);
        $company = Auth::user()->company;
        return view('invoices.ticket', compact('invoice', 'company'));
    }

    private function generateInvoiceNumber(): string
    {
        $last = Invoice::where('company_id', $this->companyId())
            ->whereNotNull('invoice_number')
            ->orderByDesc('id')
            ->value('invoice_number');

        $number = $last ? (int) substr($last, -6) + 1 : 1;
        return 'FAC-' . str_pad($number, 6, '0', STR_PAD_LEFT);
    }

    private function authorizeCompany(Invoice $invoice): void
    {
        if ($invoice->company_id !== $this->companyId()) abort(403);
    }
}
