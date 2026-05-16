<?php

namespace App\Http\Controllers;

use App\Models\AccountReceivable;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    private function cid(): int { return Auth::user()->company_id; }

    public function index()
    {
        return view('reports.index');
    }

    public function sales(Request $request)
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to   = $request->get('to',   now()->toDateString());
        $groupBy = $request->get('group_by', 'day');

        $invoices = Invoice::where('company_id', $this->cid())
            ->whereBetween('issue_date', [$from, $to])
            ->where('status', '!=', 'cancelled')
            ->with('customer')
            ->orderBy('issue_date')
            ->get();

        // Ventas agrupadas por período
        $format = match($groupBy) {
            'month' => "TO_CHAR(issue_date, 'YYYY-MM')",
            'week'  => "TO_CHAR(issue_date, 'IYYY-IW')",
            default => "TO_CHAR(issue_date, 'YYYY-MM-DD')",
        };

        $grouped = Invoice::where('company_id', $this->cid())
            ->whereBetween('issue_date', [$from, $to])
            ->where('status', '!=', 'cancelled')
            ->selectRaw("$format as period, COUNT(*) as count, SUM(total) as total, SUM(tax_amount) as tax, SUM(discount_amount) as discount")
            ->groupByRaw($format)
            ->orderByRaw($format)
            ->get();

        $totals = [
            'count'    => $invoices->count(),
            'total'    => $invoices->sum('total'),
            'tax'      => $invoices->sum('tax_amount'),
            'discount' => $invoices->sum('discount_amount'),
            'paid'     => $invoices->sum('paid_amount'),
            'balance'  => $invoices->sum('balance'),
        ];

        $company = Auth::user()->company;
        return view('reports.sales', compact('invoices', 'grouped', 'totals', 'from', 'to', 'groupBy', 'company'));
    }

    public function products(Request $request)
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to   = $request->get('to',   now()->toDateString());

        $items = InvoiceItem::join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoices.company_id', $this->cid())
            ->whereBetween('invoices.issue_date', [$from, $to])
            ->where('invoices.status', '!=', 'cancelled')
            ->selectRaw('invoice_items.product_id, invoice_items.product_name,
                         SUM(invoice_items.quantity) as qty_sold,
                         SUM(invoice_items.subtotal) as total_sold,
                         COUNT(DISTINCT invoices.id) as invoice_count')
            ->groupBy('invoice_items.product_id', 'invoice_items.product_name')
            ->orderByDesc('total_sold')
            ->get();

        $company = Auth::user()->company;
        return view('reports.products', compact('items', 'from', 'to', 'company'));
    }

    public function expenses(Request $request)
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to   = $request->get('to',   now()->toDateString());

        $expenses = Expense::where('company_id', $this->cid())
            ->whereBetween('date', [$from, $to])
            ->with('category')
            ->orderBy('date')
            ->get();

        $byCategory = $expenses->groupBy('category.name')->map(fn($g) => [
            'name'  => $g->first()->category?->name ?? 'Sin categoría',
            'total' => $g->sum('amount'),
            'count' => $g->count(),
        ])->sortByDesc('total')->values();

        $company = Auth::user()->company;
        return view('reports.expenses', compact('expenses', 'byCategory', 'from', 'to', 'company'));
    }

    public function profitLoss(Request $request)
    {
        $from  = $request->get('from', now()->startOfMonth()->toDateString());
        $to    = $request->get('to',   now()->toDateString());

        $totalSales    = Invoice::where('company_id', $this->cid())
            ->whereBetween('issue_date', [$from, $to])
            ->where('status', '!=', 'cancelled')
            ->sum('total');

        $totalExpenses = Expense::where('company_id', $this->cid())
            ->whereBetween('date', [$from, $to])
            ->sum('amount');

        $salesByType = Invoice::where('company_id', $this->cid())
            ->whereBetween('issue_date', [$from, $to])
            ->where('status', '!=', 'cancelled')
            ->selectRaw("type, COUNT(*) as count, SUM(total) as total")
            ->groupBy('type')
            ->get();

        $expByCategory = Expense::where('company_id', $this->cid())
            ->whereBetween('date', [$from, $to])
            ->join('expense_categories', 'expense_categories.id', '=', 'expenses.category_id', 'left')
            ->selectRaw('COALESCE(expense_categories.name,\'Sin categoría\') as cat, SUM(expenses.amount) as total')
            ->groupBy('expense_categories.name')
            ->orderByDesc('total')
            ->get();

        $profit  = $totalSales - $totalExpenses;
        $company = Auth::user()->company;
        return view('reports.profit-loss', compact('totalSales','totalExpenses','profit','salesByType','expByCategory','from','to','company'));
    }

    public function receivables(Request $request)
    {
        $status = $request->get('status', '');

        $receivables = AccountReceivable::where('company_id', $this->cid())
            ->when($status, fn($q) => $q->where('status', $status))
            ->with(['customer', 'invoice'])
            ->orderBy('due_date')
            ->get();

        $totals = [
            'total'   => $receivables->sum('total_amount'),
            'paid'    => $receivables->sum('paid_amount'),
            'balance' => $receivables->sum('balance'),
            'overdue' => $receivables->where('status', 'overdue')->sum('balance'),
        ];

        $company = Auth::user()->company;
        return view('reports.receivables', compact('receivables', 'totals', 'status', 'company'));
    }
}
