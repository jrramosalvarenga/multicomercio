<?php

namespace App\Http\Controllers;

use App\Models\AccountReceivable;
use App\Models\ArPayment;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccountReceivableController extends Controller
{
    private function companyId(): int { return Auth::user()->company_id; }

    public function index(Request $request)
    {
        $query = AccountReceivable::where('company_id', $this->companyId())
            ->with(['customer', 'invoice'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->customer_id, fn($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->overdue, fn($q) => $q->where('due_date', '<', now())->where('status', '!=', 'paid'))
            ->when($request->search, fn($q) => $q->whereHas('customer', fn($c) =>
                $c->where('name', 'ilike', '%' . $request->search . '%')
            ));

        $receivables = $query->orderBy('due_date')->paginate(20)->withQueryString();

        $totals = AccountReceivable::where('company_id', $this->companyId())
            ->where('status', '!=', 'paid')
            ->selectRaw('SUM(total_amount) as total, SUM(paid_amount) as paid, SUM(balance) as balance')
            ->first();

        $customers = Customer::where('company_id', $this->companyId())->where('is_active', true)->get(['id', 'name']);

        return view('accounts-receivable.index', compact('receivables', 'totals', 'customers'));
    }

    public function show(AccountReceivable $accountReceivable)
    {
        if ($accountReceivable->company_id !== $this->companyId()) abort(403);
        $accountReceivable->load(['customer', 'invoice.items', 'payments.user']);
        return view('accounts-receivable.show', compact('accountReceivable'));
    }

    public function addPayment(Request $request, AccountReceivable $accountReceivable)
    {
        if ($accountReceivable->company_id !== $this->companyId()) abort(403);

        $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . $accountReceivable->balance,
            'method' => 'required|in:cash,card,transfer,check,other',
            'payment_date' => 'required|date',
            'reference' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $accountReceivable) {
            ArPayment::create([
                'account_receivable_id' => $accountReceivable->id,
                'user_id' => Auth::id(),
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'method' => $request->method,
                'reference' => $request->reference,
                'notes' => $request->notes,
            ]);

            $accountReceivable->updateBalance();
            $accountReceivable->invoice->updateBalances();
        });

        return back()->with('success', 'Pago registrado en cuenta por cobrar.');
    }

    public function customerStatement(Customer $customer)
    {
        if ($customer->company_id !== $this->companyId()) abort(403);

        $receivables = AccountReceivable::where('company_id', $this->companyId())
            ->where('customer_id', $customer->id)
            ->with(['invoice', 'payments'])
            ->orderBy('due_date')
            ->get();

        return view('accounts-receivable.statement', compact('customer', 'receivables'));
    }
}
