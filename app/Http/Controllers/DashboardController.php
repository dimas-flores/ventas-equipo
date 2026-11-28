<?php

namespace App\Http\Controllers;

use App\Models\CashBoxMovement;
use App\Models\Product;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $from = Carbon::parse($data['from'] ?? today()->toDateString())->startOfDay();
        $to = Carbon::parse($data['to'] ?? $from->toDateString())->endOfDay();
        $user = $request->user();
        $isAdmin = $user->isAdministrator();
        $salesQuery = Sale::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', [$from, $to]);

        if (! $isAdmin) {
            $salesQuery->where('user_id', $user->id);
        }

        $expenseQuery = CashBoxMovement::query()
            ->where('type', 'exit')
            ->where('status', 'posted')
            ->whereBetween('created_at', [$from, $to])
            ->when(! $isAdmin, fn ($query) => $query->where('user_id', $user->id));

        $grossProfit = (float) DB::table('sale_details')
            ->join('sales', 'sales.id', '=', 'sale_details.sale_id')
            ->join('products', 'products.id', '=', 'sale_details.product_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', [$from, $to])
            ->when(! $isAdmin, fn ($query) => $query->where('sales.user_id', $user->id))
            ->selectRaw('COALESCE(SUM(sale_details.subtotal - (sale_details.quantity * COALESCE(sale_details.cost_price, products.purchase_price))), 0) as gross_profit')
            ->value('gross_profit');

        $common = [
            'from' => $from,
            'to' => $to,
            'salesCount' => (clone $salesQuery)->count(),
            'salesTotal' => (float) (clone $salesQuery)->sum('total'),
            'grossProfit' => $grossProfit,
            'expenseTotal' => (float) $expenseQuery->sum('amount'),
        ];

        if ($isAdmin) {
            return view('dashboard', array_merge($common, [
                'isAdmin' => true,
                'productCount' => Product::count(),
                'totalStock' => Product::sum('stock'),
                'lowStockCount' => Product::whereColumn('stock', '<=', 'min_stock')->count(),
                'recentProducts' => Product::latest()->limit(6)->get(),
            ]));
        }

        return view('dashboard', array_merge($common, [
            'isAdmin' => false,
            'recentSales' => (clone $salesQuery)
                ->with('customer')
                ->latest()
                ->limit(6)
                ->get(),
        ]));
    }
}
