<?php

namespace App\Http\Controllers;

use App\Models\AccountReceivable;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $company = Auth::user()->company;
        $companyId = $company->id;
        $today = now()->toDateString();
        $month = now()->month;
        $year = now()->year;

        $stats = [
            'sales_today' => Invoice::where('company_id', $companyId)
                ->whereDate('issue_date', $today)
                ->where('status', '!=', 'cancelled')
                ->sum('total'),

            'sales_month' => Invoice::where('company_id', $companyId)
                ->whereMonth('issue_date', $month)
                ->whereYear('issue_date', $year)
                ->where('status', '!=', 'cancelled')
                ->sum('total'),

            'expenses_month' => Expense::where('company_id', $companyId)
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->sum('amount'),

            'customers_count' => Customer::where('company_id', $companyId)->where('is_active', true)->count(),
            'products_count' => Product::where('company_id', $companyId)->where('is_active', true)->count(),

            'pending_receivable' => AccountReceivable::where('company_id', $companyId)
                ->whereIn('status', ['pending', 'partial', 'overdue'])
                ->sum('balance'),

            'overdue_receivable' => AccountReceivable::where('company_id', $companyId)
                ->where('status', 'overdue')
                ->sum('balance'),

            'low_stock_count' => Product::where('company_id', $companyId)
                ->where('track_inventory', true)
                ->whereColumn('stock', '<=', 'min_stock')
                ->count(),
        ];

        $recent_invoices = Invoice::where('company_id', $companyId)
            ->with('customer')
            ->latest()
            ->take(5)
            ->get();

        $low_stock_products = Product::where('company_id', $companyId)
            ->where('track_inventory', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->with('category')
            ->take(5)
            ->get();

        $overdue_accounts = AccountReceivable::where('company_id', $companyId)
            ->where('status', 'overdue')
            ->with('customer')
            ->orderBy('balance', 'desc')
            ->take(5)
            ->get();

        return view('dashboard', compact('stats', 'recent_invoices', 'low_stock_products', 'overdue_accounts', 'company'));
    }
}
