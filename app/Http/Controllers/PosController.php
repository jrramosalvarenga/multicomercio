<?php

namespace App\Http\Controllers;

use App\Models\AccountReceivable;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PosSession;
use App\Models\PosTransaction;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PosController extends Controller
{
    private function companyId(): int { return Auth::user()->company_id; }

    public function index()
    {
        $activeSession = PosSession::where('company_id', $this->companyId())
            ->where('user_id', Auth::id())
            ->where('status', 'open')
            ->first();

        return view('pos.index', compact('activeSession'));
    }

    public function openSession(Request $request)
    {
        $request->validate(['opening_amount' => 'required|numeric|min:0']);

        $existing = PosSession::where('company_id', $this->companyId())
            ->where('user_id', Auth::id())
            ->where('status', 'open')
            ->exists();

        if ($existing) {
            return back()->with('error', 'Ya tienes una sesión de caja abierta.');
        }

        $session = PosSession::create([
            'company_id' => $this->companyId(),
            'user_id' => Auth::id(),
            'opening_amount' => $request->opening_amount,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        return redirect()->route('pos.terminal', $session)->with('success', 'Sesión de caja abierta.');
    }

    public function terminal(PosSession $session)
    {
        if ($session->company_id !== $this->companyId() || $session->user_id !== Auth::id()) {
            abort(403);
        }
        if ($session->status !== 'open') {
            return redirect()->route('pos.index')->with('error', 'La sesión está cerrada.');
        }

        $products = Product::where('company_id', $this->companyId())
            ->where('is_active', true)
            ->with(['primaryImage', 'category'])
            ->orderBy('name')
            ->get();

        $customers = Customer::where('company_id', $this->companyId())
            ->where('is_active', true)
            ->get(['id', 'name', 'document_number', 'credit_limit', 'payment_type']);

        return view('pos.terminal', compact('session', 'products', 'customers'));
    }

    public function processSale(Request $request, PosSession $session)
    {
        if ($session->company_id !== $this->companyId()) abort(403);

        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'type' => 'required|in:cash,credit',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0|max:100',
            'payment_method' => 'required|in:cash,card,transfer,mixed',
            'paid_amount' => 'required|numeric|min:0',
            'due_date' => 'nullable|date',
        ]);

        $result = DB::transaction(function () use ($request, $session) {
            $subtotal = 0; $tax = 0; $discount = 0;

            $invoice = Invoice::create([
                'company_id' => $this->companyId(),
                'customer_id' => $request->customer_id,
                'user_id' => Auth::id(),
                'type' => $request->type,
                'status' => 'issued',
                'issue_date' => now()->toDateString(),
                'due_date' => $request->type === 'credit' ? $request->due_date : now()->toDateString(),
                'from_pos' => true,
            ]);

            $invoice->invoice_number = 'POS-' . str_pad($invoice->id, 6, '0', STR_PAD_LEFT);

            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);
                $qty = $item['quantity'];
                $price = $item['unit_price'];
                $disc = ($item['discount'] ?? 0) / 100;
                $taxRate = $product->tax_rate / 100;

                $lineBase = $qty * $price * (1 - $disc);
                $lineTax = $lineBase * $taxRate;

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'discount' => $item['discount'] ?? 0,
                    'tax_rate' => $product->tax_rate,
                    'subtotal' => $lineBase + $lineTax,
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
            $paidAmount = min($request->paid_amount, $total);
            $change = $request->paid_amount - $total;

            $invoice->update([
                'subtotal' => $subtotal, 'tax_amount' => $tax,
                'discount_amount' => $discount, 'total' => $total,
                'paid_amount' => $paidAmount, 'balance' => $total - $paidAmount,
                'status' => $paidAmount >= $total ? 'paid' : ($request->type === 'credit' ? 'issued' : 'partial'),
            ]);

            if ($paidAmount > 0) {
                Payment::create([
                    'invoice_id' => $invoice->id,
                    'user_id' => Auth::id(),
                    'amount' => $paidAmount,
                    'method' => $request->payment_method,
                    'payment_date' => now()->toDateString(),
                ]);
            }

            if ($request->type === 'credit' && $request->customer_id && $total > $paidAmount) {
                AccountReceivable::create([
                    'company_id' => $this->companyId(),
                    'customer_id' => $request->customer_id,
                    'invoice_id' => $invoice->id,
                    'total_amount' => $total,
                    'paid_amount' => $paidAmount,
                    'balance' => $total - $paidAmount,
                    'due_date' => $request->due_date,
                    'status' => $paidAmount > 0 ? 'partial' : 'pending',
                ]);
            }

            PosTransaction::create([
                'pos_session_id' => $session->id,
                'invoice_id' => $invoice->id,
                'total' => $total,
                'paid_amount' => $paidAmount,
                'change_given' => max(0, $change),
                'payment_method' => $request->payment_method,
            ]);

            return ['invoice' => $invoice, 'change' => max(0, $change)];
        });

        return response()->json([
            'success' => true,
            'invoice_id' => $result['invoice']->id,
            'invoice_number' => $result['invoice']->invoice_number,
            'total' => $result['invoice']->total,
            'change' => $result['change'],
        ]);
    }

    public function closeSession(Request $request, PosSession $session)
    {
        if ($session->company_id !== $this->companyId()) abort(403);
        $request->validate(['closing_amount' => 'required|numeric|min:0']);

        $cashSales = PosTransaction::where('pos_session_id', $session->id)
            ->where('payment_method', 'cash')->sum('total');

        $expected = $session->opening_amount + $cashSales;
        $session->update([
            'closing_amount' => $request->closing_amount,
            'expected_amount' => $expected,
            'difference' => $request->closing_amount - $expected,
            'status' => 'closed',
            'closed_at' => now(),
            'notes' => $request->notes,
        ]);

        return redirect()->route('pos.index')->with('success', 'Sesión de caja cerrada.');
    }

    public function sessions()
    {
        $sessions = PosSession::where('company_id', $this->companyId())
            ->with('user')
            ->latest()
            ->paginate(20);
        return view('pos.sessions', compact('sessions'));
    }
}
