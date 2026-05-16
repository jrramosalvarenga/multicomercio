<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseCategoryController extends Controller
{
    private function companyId(): int { return Auth::user()->company_id; }

    public function index()
    {
        $categories = ExpenseCategory::where('company_id', $this->companyId())
            ->withCount('expenses')
            ->orderBy('type')
            ->orderBy('name')
            ->get();
        return view('expense-categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:income,expense',
        ]);

        ExpenseCategory::create([
            'company_id' => $this->companyId(),
            'name'       => $request->name,
            'type'       => $request->type,
            'is_active'  => true,
        ]);

        return redirect()->route('expense-categories.index')->with('success', 'Categoría creada exitosamente.');
    }

    public function update(Request $request, ExpenseCategory $expenseCategory)
    {
        if ($expenseCategory->company_id !== $this->companyId()) abort(403);

        $request->validate([
            'name'      => 'required|string|max:100',
            'type'      => 'required|in:income,expense',
            'is_active' => 'boolean',
        ]);

        $expenseCategory->update([
            'name'      => $request->name,
            'type'      => $request->type,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('expense-categories.index')->with('success', 'Categoría actualizada.');
    }

    public function destroy(ExpenseCategory $expenseCategory)
    {
        if ($expenseCategory->company_id !== $this->companyId()) abort(403);

        if ($expenseCategory->expenses()->count() > 0) {
            return back()->with('error', 'No se puede eliminar una categoría con gastos asociados.');
        }

        $expenseCategory->delete();
        return redirect()->route('expense-categories.index')->with('success', 'Categoría eliminada.');
    }
}
