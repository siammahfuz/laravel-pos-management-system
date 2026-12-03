<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\WarehouseStock;
use Illuminate\Support\Carbon;

class ReportService
{
    public function range(?string $from, ?string $to): array
    {
        $from = $from ? Carbon::parse($from)->startOfDay() : Carbon::now()->startOfMonth();
        $to = $to ? Carbon::parse($to)->endOfDay() : Carbon::now()->endOfDay();

        if ($to->lt($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    public function salesSummary(Carbon $from, Carbon $to): array
    {
        $sales = Sale::whereBetween('sale_date', [$from, $to]);

        return [
            'gross_sales' => (clone $sales)->sum('grand_total'),
            'net_sales' => (clone $sales)->sum('grand_total'),
            'paid' => (clone $sales)->sum('paid_amount'),
            'due' => (clone $sales)->sum('due_amount'),
            'tax' => (clone $sales)->sum('tax_amount'),
            'discount' => (clone $sales)->sum('discount_amount'),
            'shipping' => (clone $sales)->sum('shipping_amount'),
            'profit' => (clone $sales)->sum('profit'),
            'cost' => (clone $sales)->sum('cost_total'),
            'count' => (clone $sales)->count(),
            'cancelled' => Sale::whereBetween('sale_date', [$from, $to])->where('status', 'cancelled')->count(),
            'expenses' => Expense::whereBetween('expense_date', [$from, $to])->sum('amount'),
            'incomes' => Income::whereBetween('income_date', [$from, $to])->sum('amount'),
            'purchases' => Purchase::whereBetween('purchase_date', [$from, $to])->sum('grand_total'),
        ];
    }

    public function dailySales(Carbon $from, Carbon $to): array
    {
        $rows = Sale::whereBetween('sale_date', [$from, $to])
            ->selectRaw('DATE(sale_date) as day, COUNT(*) as orders, SUM(grand_total) as total, SUM(profit) as profit, SUM(due_amount) as due')
            ->groupByRaw('DATE(sale_date)')
            ->orderBy('day')
            ->get();

        return [
            'labels' => $rows->pluck('day')->all(),
            'totals' => $rows->pluck('total')->map(fn ($v) => round((float) $v, 2))->all(),
            'profits' => $rows->pluck('profit')->map(fn ($v) => round((float) $v, 2))->all(),
            'orders' => $rows->pluck('orders')->all(),
        ];
    }

    public function productSales(Carbon $from, Carbon $to, int $limit = 100)
    {
        return SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereBetween('sales.sale_date', [$from, $to])
            ->where('sales.status', '!=', 'cancelled')
            ->selectRaw('products.name, products.sku, categories.name as category, SUM(sale_items.quantity) as quantity, SUM(sale_items.total) as revenue, SUM(sale_items.quantity * sale_items.cost_price) as cost')
            ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();
    }

    public function purchaseReport(Carbon $from, Carbon $to)
    {
        return PurchaseItem::query()
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->join('products', 'products.id', '=', 'purchase_items.product_id')
            ->join('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->whereBetween('purchases.purchase_date', [$from, $to])
            ->selectRaw('products.name, products.sku, suppliers.name as supplier, SUM(purchase_items.quantity) as quantity, SUM(purchase_items.total) as total')
            ->groupBy('products.id', 'products.name', 'products.sku', 'suppliers.id', 'suppliers.name')
            ->orderByDesc('total')
            ->get();
    }

    public function stockReport(?int $warehouseId = null)
    {
        return WarehouseStock::query()
            ->join('products', 'products.id', '=', 'warehouse_stocks.product_id')
            ->join('warehouses', 'warehouses.id', '=', 'warehouse_stocks.warehouse_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->when($warehouseId, fn ($q) => $q->where('warehouse_stocks.warehouse_id', $warehouseId))
            ->selectRaw('products.name, products.sku, products.min_stock, categories.name as category, warehouses.name as warehouse, warehouse_stocks.quantity, products.purchase_price, products.selling_price, (warehouse_stocks.quantity * products.purchase_price) as stock_cost, (warehouse_stocks.quantity * products.selling_price) as stock_retail')
            ->orderBy('products.name')
            ->get();
    }

    public function expenseReport(Carbon $from, Carbon $to)
    {
        return Expense::with(['category', 'paymentMethod'])
            ->whereBetween('expense_date', [$from, $to])
            ->orderBy('expense_date')
            ->get();
    }

    public function customerDues()
    {
        return Customer::where('balance', '>', 0)->orderByDesc('balance')->get();
    }

    public function supplierDues()
    {
        return Supplier::where('balance', '>', 0)->orderByDesc('balance')->get();
    }

    public function taxReport(Carbon $from, Carbon $to)
    {
        return Sale::whereBetween('sale_date', [$from, $to])
            ->where('status', '!=', 'cancelled')
            ->selectRaw('invoice_no, sale_date, subtotal, tax_amount, grand_total')
            ->orderBy('sale_date')
            ->get();
    }
}
