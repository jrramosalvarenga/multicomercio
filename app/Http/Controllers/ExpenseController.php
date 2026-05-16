<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    private function companyId(): int { return Auth::user()->company_id; }

    public function index(Request $request)
    {
        $query = Expense::where('company_id', $this->companyId())
            ->with(['category', 'user'])
            ->when($request->category_id, fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->date_from, fn($q) => $q->whereDate('date', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('date', '<=', $request->date_to))
            ->when($request->search, fn($q) => $q->where('description', 'ilike', '%' . $request->search . '%'));

        $expenses = $query->orderByDesc('date')->paginate(20)->withQueryString();
        $total = $query->sum('amount');
        $categories = ExpenseCategory::where('company_id', $this->companyId())->get();

        return view('expenses.index', compact('expenses', 'total', 'categories'));
    }

    public function create()
    {
        $categories = ExpenseCategory::where('company_id', $this->companyId())
            ->where('is_active', true)
            ->where('type', 'expense')
            ->get();
        return view('expenses.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:expense_categories,id',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'reference' => 'nullable|string|max:100',
            'payment_method' => 'required|in:cash,card,transfer,check,other',
            'notes' => 'nullable|string',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('expenses', 'public');
        }

        Expense::create([
            ...$validated,
            'company_id' => $this->companyId(),
            'user_id' => Auth::id(),
            'attachment' => $attachmentPath,
        ]);

        return redirect()->route('expenses.index')->with('success', 'Gasto registrado exitosamente.');
    }

    public function edit(Expense $expense)
    {
        $this->authorize($expense);
        $categories = ExpenseCategory::where('company_id', $this->companyId())->where('type', 'expense')->get();
        return view('expenses.edit', compact('expense', 'categories'));
    }

    public function update(Request $request, Expense $expense)
    {
        $this->authorize($expense);
        $validated = $request->validate([
            'category_id' => 'nullable|exists:expense_categories,id',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'reference' => 'nullable|string|max:100',
            'payment_method' => 'required|in:cash,card,transfer,check,other',
            'notes' => 'nullable|string',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        if ($request->hasFile('attachment')) {
            if ($expense->attachment) Storage::disk('public')->delete($expense->attachment);
            $validated['attachment'] = $request->file('attachment')->store('expenses', 'public');
        }

        $expense->update($validated);
        return redirect()->route('expenses.index')->with('success', 'Gasto actualizado.');
    }

    public function destroy(Expense $expense)
    {
        $this->authorize($expense);
        if ($expense->attachment) Storage::disk('public')->delete($expense->attachment);
        $expense->delete();
        return redirect()->route('expenses.index')->with('success', 'Gasto eliminado.');
    }

    private function authorize(Expense $expense): void
    {
        if ($expense->company_id !== $this->companyId()) abort(403);
    }
}
