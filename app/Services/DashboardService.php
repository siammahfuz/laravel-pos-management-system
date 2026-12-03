<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\Supplier;
use App\Models\WarehouseStock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function stats(): array
    {
        $today = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();

        $completedSales = Sale::completed();

        $stock = WarehouseStock::query()
            ->selectRaw('product_id, SUM(quantity) as total_quantity')
            ->groupBy('product_id');

        $productsWithStock = Product::query()
            ->leftJoinSub($stock, 'stock', fn ($join) => $join->on('stock.product_id', '=', 'products.id'))
            ->selectRaw('products.id, products.min_stock, products.purchase_price, products.selling_price, COALESCE(stock.total_quantity, 0) as quantity');

        $lowStock = (clone $productsWithStock)
            ->whereRaw('COALESCE(stock.total_quantity, 0) > 0')
            ->whereRaw('COALESCE(stock.total_quantity, 0) <= products.min_stock')
            ->count();

        $outOfStock = (clone $productsWithStock)
            ->whereRaw('COALESCE(stock.total_quantity, 0) <= 0')
            ->count();

        $inventory = (clone $productsWithStock)->get();
        $inventoryCost = $inventory->sum(fn ($p) => (float) $p->quantity * (float) $p->purchase_price);
        $inventoryRetail = $inventory->sum(fn ($p) => (float) $p->quantity * (float) $p->selling_price);

        return [
            'today_sales' => (clone $completedSales)->whereDate('sale_date', $today)->sum('grand_total'),
            'today_transactions' => (clone $completedSales)->whereDate('sale_date', $today)->count(),
            'month_sales' => (clone $completedSales)->where('sale_date', '>=', $monthStart)->sum('grand_total'),
            'total_revenue' => (clone $completedSales)->sum('grand_total'),
            'total_profit' => (clone $completedSales)->sum('profit'),
            'total_expenses' => Expense::sum('amount'),
            'total_products' => Product::count(),
            'total_categories' => Category::count(),
            'total_customers' => Customer::count(),
            'total_suppliers' => Supplier::count(),
            'low_stock' => $lowStock,
            'out_of_stock' => $outOfStock,
            'total_purchases' => Purchase::received()->sum('grand_total'),
            'total_transactions' => Sale::count() + Purchase::count(),
            'inventory_cost' => $inventoryCost,
            'inventory_retail' => $inventoryRetail,
            'total_stock_units' => $inventory->sum('quantity'),
            'receivable' => Customer::where('balance', '>', 0)->sum('balance'),
            'payable' => Supplier::where('balance', '>', 0)->sum('balance'),
        ];
    }

    public function recentSales(int $limit = 5)
    {
        return Sale::with(['customer', 'user'])->latest('sale_date')->latest('id')->limit($limit)->get();
    }

    public function recentPurchases(int $limit = 5)
    {
        return Purchase::with(['supplier', 'user'])->latest('purchase_date')->latest('id')->limit($limit)->get();
    }

    public function topProducts(int $limit = 5)
    {
        return SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'completed')
            ->where('sales.sale_date', '>=', Carbon::now()->subDays(30))
            ->selectRaw('products.id, products.name, products.sku, SUM(sale_items.quantity) as sold_quantity, SUM(sale_items.total) as revenue')
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderByDesc('sold_quantity')
            ->limit($limit)
            ->get();
    }

    /**
     * Monthly sales and profit for the current calendar year.
     */
    public function monthlySales(): array
    {
        $sales = Sale::completed()
            ->whereBetween('sale_date', [Carbon::now()->startOfYear(), Carbon::now()->endOfYear()])
            ->get(['sale_date', 'grand_total', 'profit']);

        $labels = [];
        $totals = [];
        $profits = [];

        for ($i = 1; $i <= 12; $i++) {
            $labels[] = Carbon::create(null, $i, 1)->format('M');
            $monthly = $sales->filter(fn ($s) => (int) $s->sale_date->month === $i);
            $totals[] = round((float) $monthly->sum('grand_total'), 2);
            $profits[] = round((float) $monthly->sum('profit'), 2);
        }

        return compact('labels', 'totals', 'profits');
    }

    public function yearlyRevenue(): array
    {
        $labels = [];
        $totals = [];
        $startYear = Carbon::now()->year - 4;

        for ($year = $startYear; $year <= Carbon::now()->year; $year++) {
            $labels[] = (string) $year;
            $totals[] = round((float) Sale::completed()
                ->whereYear('sale_date', $year)
                ->sum('grand_total'), 2);
        }

        return compact('labels', 'totals');
    }

    public function paymentMethodStats(): array
    {
        $rows = SalePayment::query()
            ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->join('payment_methods', 'payment_methods.id', '=', 'sale_payments.payment_method_id')
            ->where('sales.status', 'completed')
            ->selectRaw('payment_methods.name, SUM(sale_payments.amount) as total')
            ->groupBy('payment_methods.id', 'payment_methods.name')
            ->orderByDesc('total')
            ->get();

        return [
            'labels' => $rows->pluck('name')->all(),
            'totals' => $rows->pluck('total')->map(fn ($v) => round((float) $v, 2))->all(),
        ];
    }

    public function salesCategoryStats(): array
    {
        $rows = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('sales.status', 'completed')
            ->selectRaw("COALESCE(categories.name, 'Uncategorised') as name, SUM(sale_items.total) as total")
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        return [
            'labels' => $rows->pluck('name')->all(),
            'totals' => $rows->pluck('total')->map(fn ($v) => round((float) $v, 2))->all(),
        ];
    }
}
