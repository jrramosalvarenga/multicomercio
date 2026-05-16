<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductOffer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    private function companyId(): int
    {
        return Auth::user()->company_id;
    }

    public function index(Request $request)
    {
        $query = Product::where('company_id', $this->companyId())
            ->with(['category', 'primaryImage'])
            ->when($request->search, fn($q) => $q->where(fn($q2) =>
                $q2->where('name', 'ilike', '%' . $request->search . '%')
                    ->orWhere('sku', 'ilike', '%' . $request->search . '%')
                    ->orWhere('barcode', 'ilike', '%' . $request->search . '%')
            ))
            ->when($request->category_id, fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->status === 'active', fn($q) => $q->where('is_active', true))
            ->when($request->status === 'inactive', fn($q) => $q->where('is_active', false))
            ->when($request->low_stock, fn($q) => $q->where('track_inventory', true)->whereColumn('stock', '<=', 'min_stock'));

        $products = $query->orderBy('name')->paginate(20)->withQueryString();
        $categories = Category::where('company_id', $this->companyId())->where('is_active', true)->get();

        return view('products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::where('company_id', $this->companyId())->where('is_active', true)->get();
        return view('products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'sku' => 'nullable|string|max:100',
            'barcode' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'stock' => 'required|numeric|min:0',
            'min_stock' => 'nullable|numeric|min:0',
            'unit' => 'required|string|max:20',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'track_inventory' => 'boolean',
            'images.*' => 'nullable|image|max:2048',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $product = Product::create([
                ...$validated,
                'company_id' => $this->companyId(),
                'is_active' => true,
                'track_inventory' => $request->boolean('track_inventory', true),
            ]);

            if ($validated['stock'] > 0) {
                InventoryMovement::create([
                    'company_id' => $this->companyId(),
                    'product_id' => $product->id,
                    'user_id' => Auth::id(),
                    'type' => 'in',
                    'quantity' => $validated['stock'],
                    'cost' => $validated['cost'] ?? 0,
                    'reference' => 'Stock inicial',
                ]);
            }

            if ($request->hasFile('images')) {
                $this->storeImages($product, $request->file('images'));
            }
        });

        return redirect()->route('products.index')->with('success', 'Producto creado exitosamente.');
    }

    public function show(Product $product)
    {
        $this->authorizeCompany($product);
        $product->load(['category', 'images', 'offers', 'inventoryMovements' => fn($q) => $q->latest()->take(10)]);
        return view('products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $this->authorizeCompany($product);
        $categories = Category::where('company_id', $this->companyId())->where('is_active', true)->get();
        $product->load(['images', 'offers']);
        return view('products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizeCompany($product);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'sku' => 'nullable|string|max:100',
            'barcode' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'min_stock' => 'nullable|numeric|min:0',
            'unit' => 'required|string|max:20',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'track_inventory' => 'boolean',
            'is_active' => 'boolean',
            'images.*' => 'nullable|image|max:2048',
        ]);

        $product->update([
            ...$validated,
            'track_inventory' => $request->boolean('track_inventory', true),
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($request->hasFile('images')) {
            $this->storeImages($product, $request->file('images'));
        }

        return redirect()->route('products.show', $product)->with('success', 'Producto actualizado.');
    }

    public function destroy(Product $product)
    {
        $this->authorizeCompany($product);
        $product->update(['is_active' => false]);
        return redirect()->route('products.index')->with('success', 'Producto desactivado.');
    }

    public function setPrimaryImage(Request $request, Product $product)
    {
        $this->authorizeCompany($product);
        $product->images()->update(['is_primary' => false]);
        ProductImage::where('id', $request->image_id)->where('product_id', $product->id)->update(['is_primary' => true]);
        return back()->with('success', 'Imagen principal actualizada.');
    }

    public function deleteImage(ProductImage $image)
    {
        $product = $image->product;
        $this->authorizeCompany($product);
        Storage::disk('public')->delete($image->path);
        $image->delete();
        return back()->with('success', 'Imagen eliminada.');
    }

    public function adjustStock(Request $request, Product $product)
    {
        $this->authorizeCompany($product);
        $request->validate([
            'type' => 'required|in:in,out,adjustment',
            'quantity' => 'required|numeric|min:0.001',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $product) {
            InventoryMovement::create([
                'company_id' => $this->companyId(),
                'product_id' => $product->id,
                'user_id' => Auth::id(),
                'type' => $request->type,
                'quantity' => $request->quantity,
                'cost' => $product->cost,
                'reference' => 'Ajuste manual',
                'notes' => $request->notes,
            ]);

            $delta = $request->type === 'out' ? -$request->quantity : $request->quantity;
            if ($request->type === 'adjustment') {
                $product->update(['stock' => $request->quantity]);
            } else {
                $product->increment('stock', $delta);
            }
        });

        return back()->with('success', 'Stock ajustado correctamente.');
    }

    private function storeImages(Product $product, array $files): void
    {
        $hasPrimary = $product->images()->where('is_primary', true)->exists();

        foreach ($files as $index => $file) {
            $path = $file->store('products', 'public');
            ProductImage::create([
                'product_id' => $product->id,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'is_primary' => !$hasPrimary && $index === 0,
                'sort_order' => $product->images()->count() + $index,
            ]);
            if (!$hasPrimary && $index === 0) $hasPrimary = true;
        }
    }

    private function authorizeCompany(Product $product): void
    {
        if ($product->company_id !== $this->companyId()) {
            abort(403);
        }
    }
}
