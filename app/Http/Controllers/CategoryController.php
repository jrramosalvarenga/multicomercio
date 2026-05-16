<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CategoryController extends Controller
{
    private function companyId(): int { return Auth::user()->company_id; }

    public function index()
    {
        $categories = Category::where('company_id', $this->companyId())
            ->with(['parent', 'children'])
            ->withCount('products')
            ->orderBy('name')
            ->get();
        return view('categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'parent_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string',
        ]);

        Category::create([
            'company_id' => $this->companyId(),
            'name' => $request->name,
            'parent_id' => $request->parent_id,
            'description' => $request->description,
            'is_active' => true,
        ]);

        return redirect()->route('categories.index')->with('success', 'Categoría creada.');
    }

    public function update(Request $request, Category $category)
    {
        if ($category->company_id !== $this->companyId()) abort(403);
        $request->validate(['name' => 'required|string|max:100']);
        $category->update($request->only(['name', 'description', 'parent_id', 'is_active']));
        return redirect()->route('categories.index')->with('success', 'Categoría actualizada.');
    }

    public function destroy(Category $category)
    {
        if ($category->company_id !== $this->companyId()) abort(403);
        $category->update(['is_active' => false]);
        return redirect()->route('categories.index')->with('success', 'Categoría desactivada.');
    }
}
