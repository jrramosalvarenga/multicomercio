<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    private function cid(): int { return Auth::user()->company_id; }

    public function index(Request $request)
    {
        $query = Product::where('company_id', $this->cid())
            ->where('track_inventory', true)
            ->with(['category', 'primaryImage'])
            ->when($request->search, fn($q) => $q->where(fn($q2) =>
                $q2->where('name', 'ilike', '%'.$request->search.'%')
                    ->orWhere('sku',  'ilike', '%'.$request->search.'%')
            ))
            ->when($request->category_id, fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->status === 'low',  fn($q) => $q->whereColumn('stock', '<=', 'min_stock')->where('stock', '>', 0))
            ->when($request->status === 'out',  fn($q) => $q->where('stock', '<=', 0))
            ->when($request->status === 'ok',   fn($q) => $q->whereColumn('stock', '>', 'min_stock'))
            ->when($request->is_active !== null && $request->is_active !== '', fn($q) => $q->where('is_active', (bool)$request->is_active));

        $products = $query->orderBy('name')->paginate(30)->withQueryString();

        // Totales de inventario
        $totals = Product::where('company_id', $this->cid())
            ->where('track_inventory', true)
            ->selectRaw('
                COUNT(*)                                     as total_products,
                SUM(stock)                                   as total_units,
                SUM(stock * cost)                            as total_cost_value,
                SUM(stock * price)                           as total_sale_value,
                SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END) as out_of_stock,
                SUM(CASE WHEN stock > 0 AND stock <= min_stock THEN 1 ELSE 0 END) as low_stock
            ')
            ->first();

        $categories = Category::where('company_id', $this->cid())->get();
        $company    = Auth::user()->company;

        return view('inventory.index', compact('products', 'totals', 'categories', 'company'));
    }

    public function movements(Request $request)
    {
        $movements = InventoryMovement::where('company_id', $this->cid())
            ->with(['product', 'user'])
            ->when($request->product_id, fn($q) => $q->where('product_id', $request->product_id))
            ->when($request->type,       fn($q) => $q->where('type', $request->type))
            ->when($request->date_from,  fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to,    fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $products = Product::where('company_id', $this->cid())
            ->where('track_inventory', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku']);

        $company = Auth::user()->company;
        return view('inventory.movements', compact('movements', 'products', 'company'));
    }

    public function adjust(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'type'       => 'required|in:in,out,adjustment',
            'quantity'   => 'required|numeric|min:0.001',
            'notes'      => 'nullable|string|max:255',
        ]);

        $product = Product::where('company_id', $this->cid())
            ->findOrFail($request->product_id);

        DB::transaction(function () use ($request, $product) {
            InventoryMovement::create([
                'company_id' => $this->cid(),
                'product_id' => $product->id,
                'user_id'    => Auth::id(),
                'type'       => $request->type,
                'quantity'   => $request->quantity,
                'cost'       => $product->cost,
                'reference'  => 'Ajuste manual',
                'notes'      => $request->notes,
            ]);

            if ($request->type === 'adjustment') {
                $product->update(['stock' => $request->quantity]);
            } elseif ($request->type === 'in') {
                $product->increment('stock', $request->quantity);
            } else {
                $newStock = max(0, $product->stock - $request->quantity);
                $product->update(['stock' => $newStock]);
            }
        });

        return back()->with('success', 'Ajuste de inventario aplicado correctamente.');
    }

    public function alerts()
    {
        $lowStock = Product::where('company_id', $this->cid())
            ->where('track_inventory', true)
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->whereColumn('stock', '<=', 'min_stock')
            ->with(['category', 'primaryImage'])
            ->orderBy('stock')
            ->get();

        $outOfStock = Product::where('company_id', $this->cid())
            ->where('track_inventory', true)
            ->where('is_active', true)
            ->where('stock', '<=', 0)
            ->with(['category', 'primaryImage'])
            ->orderBy('name')
            ->get();

        $company = Auth::user()->company;
        return view('inventory.alerts', compact('lowStock', 'outOfStock', 'company'));
    }
}
