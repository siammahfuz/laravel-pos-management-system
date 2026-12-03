<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(private StockService $stockService)
    {
    }

    public function index(Request $request): View
    {
        $warehouseId = $request->input('warehouse', Warehouse::default()?->id);

        $stocks = WarehouseStock::query()
            ->with(['product.category', 'product.unit', 'warehouse'])
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->search.'%';
                $query->whereHas('product', fn ($p) => $p->where('name', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('barcode', 'like', $term));
            })
            ->when($request->filled('stock'), function ($query) use ($request) {
                if ($request->stock === 'low') {
                    $query->whereColumn('quantity', '<=', 'quantity')->whereRaw('quantity > 0')
                        ->whereHas('product', fn ($p) => $p->whereColumn('warehouse_stocks.quantity', '<=', 'products.min_stock'));
                } elseif ($request->stock === 'out') {
                    $query->where('quantity', '<=', 0);
                }
            })
            ->orderBy('warehouse_id')
            ->orderBy('product_id')
            ->paginate(25)
            ->withQueryString();

        return view('inventory.index', [
            'stocks' => $stocks,
            'warehouses' => Warehouse::orderBy('name')->get(),
            'warehouseId' => $warehouseId,
            'summary' => [
                'skus' => WarehouseStock::when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))->count(),
                'units' => WarehouseStock::when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))->sum('quantity'),
                'value' => WarehouseStock::query()
                    ->join('products', 'products.id', '=', 'warehouse_stocks.product_id')
                    ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
                    ->sum(DB::raw('warehouse_stocks.quantity * products.purchase_price')),
            ],
        ]);
    }

    public function movements(Request $request): View
    {
        $movements = StockMovement::query()
            ->with(['product', 'warehouse', 'user'])
            ->when($request->filled('warehouse'), fn ($q) => $q->where('warehouse_id', $request->warehouse))
            ->when($request->filled('product'), fn ($q) => $q->where('product_id', $request->product))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('moved_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('moved_at', '<=', $request->to))
            ->latest('moved_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('inventory.movements', [
            'movements' => $movements,
            'warehouses' => Warehouse::orderBy('name')->get(),
            'types' => StockMovement::query()->select('type')->distinct()->orderBy('type')->pluck('type'),
        ]);
    }

    public function adjustForm(Request $request): View
    {
        return view('inventory.adjust', [
            'warehouses' => Warehouse::active()->orderBy('name')->get(),
            'products' => Product::active()->orderBy('name')->get(['id', 'name', 'sku', 'barcode']),
            'selectedWarehouse' => $request->input('warehouse', Warehouse::default()?->id),
            'selectedProduct' => $request->input('product'),
        ]);
    }

    public function adjust(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'min:0'],
            'note' => ['required', 'string', 'max:500'],
        ]);

        $this->stockService->adjust(
            (int) $data['warehouse_id'],
            (int) $data['product_id'],
            (float) $data['quantity'],
            $data['note']
        );

        $product = Product::find($data['product_id']);
        ActivityLog::record('adjust', 'inventory', "Adjusted stock for {$product->name} to {$data['quantity']}", $product);

        return redirect()->route('inventory.index', ['warehouse' => $data['warehouse_id']])
            ->with('success', 'Stock adjusted successfully.');
    }

    /**
     * Live stock lookup used by the adjustment form and transfers.
     */
    public function stockLookup(Request $request)
    {
        $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'product_id' => ['required', 'exists:products,id'],
        ]);

        $stock = WarehouseStock::where('warehouse_id', $request->warehouse_id)
            ->where('product_id', $request->product_id)
            ->first();

        return response()->json([
            'quantity' => (float) ($stock->quantity ?? 0),
            'product' => Product::find($request->product_id, ['id', 'name', 'sku', 'purchase_price']),
        ]);
    }
}
