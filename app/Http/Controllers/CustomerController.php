<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerController extends Controller
{
    private function companyId(): int { return Auth::user()->company_id; }

    public function index(Request $request)
    {
        $customers = Customer::where('company_id', $this->companyId())
            ->when($request->search, fn($q) => $q->where(fn($q2) =>
                $q2->where('name', 'ilike', '%' . $request->search . '%')
                    ->orWhere('document_number', 'ilike', '%' . $request->search . '%')
                    ->orWhere('phone', 'ilike', '%' . $request->search . '%')
            ))
            ->when(isset($request->status), fn($q) => $q->where('is_active', $request->status === 'active'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'document_type' => 'required|in:cedula,ruc,passport,other',
            'document_number' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'credit_limit' => 'nullable|numeric|min:0',
            'payment_type' => 'required|in:cash,credit,both',
        ]);

        Customer::create([...$validated, 'company_id' => $this->companyId(), 'is_active' => true]);

        return redirect()->route('customers.index')->with('success', 'Cliente creado exitosamente.');
    }

    public function show(Customer $customer)
    {
        $this->authorize($customer);
        $customer->load([
            'invoices' => fn($q) => $q->latest()->take(10),
            'accountsReceivable' => fn($q) => $q->where('status', '!=', 'paid')->orderBy('due_date'),
        ]);
        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        $this->authorize($customer);
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $this->authorize($customer);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'document_type' => 'required|in:cedula,ruc,passport,other',
            'document_number' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'credit_limit' => 'nullable|numeric|min:0',
            'payment_type' => 'required|in:cash,credit,both',
            'is_active' => 'boolean',
        ]);

        $customer->update([...$validated, 'is_active' => $request->boolean('is_active', true)]);
        return redirect()->route('customers.show', $customer)->with('success', 'Cliente actualizado.');
    }

    public function destroy(Customer $customer)
    {
        $this->authorize($customer);
        $customer->update(['is_active' => false]);
        return redirect()->route('customers.index')->with('success', 'Cliente desactivado.');
    }

    public function search(Request $request)
    {
        $customers = Customer::where('company_id', $this->companyId())
            ->where('is_active', true)
            ->where(fn($q) =>
                $q->where('name', 'ilike', '%' . $request->q . '%')
                    ->orWhere('document_number', 'ilike', '%' . $request->q . '%')
            )
            ->get(['id', 'name', 'document_number', 'phone', 'credit_limit', 'payment_type']);

        return response()->json($customers);
    }

    private function authorize(Customer $customer): void
    {
        if ($customer->company_id !== $this->companyId()) abort(403);
    }
}
