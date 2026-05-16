<?php

namespace App\Http\Controllers;

use App\Models\InventoryMovement;
use App\Models\Invoice;
use App\Models\InvoiceReturn;
use App\Models\ReturnItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReturnController extends Controller
{
    private function companyId(): int { return Auth::user()->company_id; }

    public function index(Request $request)
    {
        $returns = InvoiceReturn::where('company_id', $this->companyId())
            ->with(['invoice.customer', 'user'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return view('returns.index', compact('returns'));
    }

    public function create(Invoice $invoice)
    {
        if ($invoice->company_id !== $this->companyId()) abort(403);
        if ($invoice->isCancelled()) return back()->with('error', 'No se pueden hacer devoluciones de facturas canceladas.');

        $invoice->load(['items.product', 'customer']);
        return view('returns.create', compact('invoice'));
    }

    public function store(Request $request, Invoice $invoice)
    {
        if ($invoice->company_id !== $this->companyId()) abort(403);

        $request->validate([
            'reason' => 'required|string',
            'refund_method' => 'required|in:cash,credit_note,exchange',
            'items' => 'required|array|min:1',
            'items.*.invoice_item_id' => 'required|exists:invoice_items,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.reason' => 'nullable|string',
        ]);

        $return = DB::transaction(function () use ($request, $invoice) {
            $total = 0;

            $return = InvoiceReturn::create([
                'company_id' => $this->companyId(),
                'invoice_id' => $invoice->id,
                'user_id' => Auth::id(),
                'reason' => $request->reason,
                'refund_method' => $request->refund_method,
                'status' => 'pending',
                'return_number' => 'DEV-' . str_pad(InvoiceReturn::count() + 1, 6, '0', STR_PAD_LEFT),
            ]);

            foreach ($request->items as $itemData) {
                $invoiceItem = $invoice->items()->findOrFail($itemData['invoice_item_id']);
                $qty = min($itemData['quantity'], $invoiceItem->quantity);
                $subtotal = $qty * $invoiceItem->unit_price;

                ReturnItem::create([
                    'return_id' => $return->id,
                    'invoice_item_id' => $invoiceItem->id,
                    'product_id' => $invoiceItem->product_id,
                    'product_name' => $invoiceItem->product_name,
                    'quantity' => $qty,
                    'unit_price' => $invoiceItem->unit_price,
                    'subtotal' => $subtotal,
                    'reason' => $itemData['reason'] ?? null,
                ]);

                $total += $subtotal;
            }

            $return->update(['total' => $total]);
            return $return;
        });

        return redirect()->route('returns.show', $return)->with('success', 'Devolución creada y pendiente de aprobación.');
    }

    public function show(InvoiceReturn $return)
    {
        if ($return->company_id !== $this->companyId()) abort(403);
        $return->load(['invoice.customer', 'items.product', 'user']);
        return view('returns.show', compact('return'));
    }

    public function approve(InvoiceReturn $return)
    {
        if ($return->company_id !== $this->companyId()) abort(403);
        if ($return->status !== 'pending') return back()->with('error', 'Esta devolución ya fue procesada.');

        DB::transaction(function () use ($return) {
            foreach ($return->items as $item) {
                if ($item->product && $item->product->track_inventory) {
                    $item->product->increment('stock', $item->quantity);
                    InventoryMovement::create([
                        'company_id' => $this->companyId(),
                        'product_id' => $item->product_id,
                        'user_id' => Auth::id(),
                        'type' => 'return',
                        'quantity' => $item->quantity,
                        'cost' => $item->product->cost,
                        'reference' => $return->return_number,
                    ]);
                }
            }

            $return->update(['status' => 'approved']);
        });

        return back()->with('success', 'Devolución aprobada y stock actualizado.');
    }

    public function reject(InvoiceReturn $return)
    {
        if ($return->company_id !== $this->companyId()) abort(403);
        if ($return->status !== 'pending') return back()->with('error', 'Esta devolución ya fue procesada.');

        $return->update(['status' => 'rejected']);
        return back()->with('success', 'Devolución rechazada.');
    }
}
