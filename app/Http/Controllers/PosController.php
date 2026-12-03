<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\HeldSale;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Warehouse;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosController extends Controller
{
    public function __construct(private SaleService $saleService)
    {
    }

    public function index()
    {
        $warehouse = Warehouse::default();
        abort_unless($warehouse, 500, 'No warehouse configured.');

        return view('pos.index', [
            'warehouses' => Warehouse::active()->orderBy('name')->get(),
            'activeWarehouse' => $warehouse,
            'categories' => Category::whereNull('parent_id')->where('status', 'active')->orderBy('name')->get(),
            'customers' => Customer::active()->orderBy('name')->limit(300)->get(),
            'paymentMethods' => PaymentMethod::active()->get(),
            'heldSales' => HeldSale::withCount('items')->where('user_id', auth()->id())->latest()->get(),
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $warehouseId = (int) $request->input('warehouse_id', Warehouse::default()?->id);

        $products = Product::query()
            ->active()
            ->when($request->filled('category'), fn ($q) => $q->where(fn ($query) => $query->where('category_id', $request->category)->orWhere('subcategory_id', $request->category)))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->q.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('barcode', 'like', $term));
            })
            ->withSum(['warehouseStocks as stock' => fn ($q) => $q->where('warehouse_id', $warehouseId)], 'quantity')
            ->orderBy('name')
            ->limit(80)
            ->get()
            ->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'price' => (float) $product->selling_price,
                'wholesale_price' => (float) ($product->wholesale_price ?: $product->selling_price),
                'tax_rate' => (float) $product->tax_rate,
                'stock' => (float) ($product->stock ?? 0),
                'image' => $product->image_url,
                'unit' => $product->unit?->short_name,
            ]);

        return response()->json(['products' => $products]);
    }

    public function barcode(Request $request): JsonResponse
    {
        $code = trim((string) $request->input('code'));
        $warehouseId = (int) $request->input('warehouse_id', Warehouse::default()?->id);

        $product = Product::active()
            ->where(fn ($q) => $q->where('barcode', $code)->orWhere('sku', $code))
            ->withSum(['warehouseStocks as stock' => fn ($q) => $q->where('warehouse_id', $warehouseId)], 'quantity')
            ->first();

        if (! $product) {
            return response()->json(['message' => 'No product found for this code.'], 404);
        }

        return response()->json([
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'price' => (float) $product->selling_price,
                'wholesale_price' => (float) ($product->wholesale_price ?: $product->selling_price),
                'tax_rate' => (float) $product->tax_rate,
                'stock' => (float) ($product->stock ?? 0),
                'image' => $product->image_url,
                'unit' => $product->unit?->short_name,
            ],
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_token' => ['required', 'string', 'min:8', 'max:80'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'discount_type' => ['nullable', 'in:fixed,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'shipping_amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'payments' => ['nullable', 'array'],
            'payments.*.payment_method_id' => ['required_with:payments', 'exists:payment_methods,id'],
            'payments.*.amount' => ['required_with:payments', 'numeric', 'min:0'],
            'payments.*.reference_no' => ['nullable', 'string', 'max:100'],
        ]);

        $sale = $this->saleService->create(
            collect($data)->except('items', 'payments')->all(),
            $data['items'],
            $data['payments'] ?? []
        );

        return response()->json([
            'success' => true,
            'sale_id' => $sale->id,
            'invoice_no' => $sale->invoice_no,
            'grand_total' => (float) $sale->grand_total,
            'change' => (float) $sale->change_amount,
            'receipt_url' => route('sales.receipt', $sale),
            'invoice_url' => route('sales.invoice', $sale),
            'message' => 'Sale completed successfully.',
        ], 201);
    }

    public function hold(Request $request): JsonResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'note' => ['nullable', 'string', 'max:500'],
            'discount_type' => ['nullable', 'in:fixed,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $held = DB::transaction(function () use ($data) {
            $held = HeldSale::create([
                'reference_no' => 'HOLD-'.now()->format('YmdHis').'-'.strtoupper(\Illuminate\Support\Str::random(3)),
                'customer_id' => $data['customer_id'] ?? null,
                'warehouse_id' => $data['warehouse_id'],
                'user_id' => auth()->id(),
                'discount_type' => $data['discount_type'] ?? 'fixed',
                'discount_value' => $data['discount_value'] ?? 0,
                'note' => $data['note'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $held->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_amount' => $item['discount_amount'] ?? 0,
                ]);
            }

            return $held;
        });

        return response()->json(['success' => true, 'held_id' => $held->id, 'reference_no' => $held->reference_no]);
    }

    public function held(HeldSale $heldSale): JsonResponse
    {
        abort_unless($heldSale->user_id === auth()->id(), 403);

        $heldSale->load(['items.product.unit', 'customer']);

        return response()->json([
            'id' => $heldSale->id,
            'customer_id' => $heldSale->customer_id,
            'warehouse_id' => $heldSale->warehouse_id,
            'discount_type' => $heldSale->discount_type,
            'discount_value' => (float) $heldSale->discount_value,
            'note' => $heldSale->note,
            'items' => $heldSale->items->map(fn ($item) => [
                'id' => $item->product_id,
                'name' => $item->product?->name,
                'sku' => $item->product?->sku,
                'price' => (float) $item->unit_price,
                'quantity' => (float) $item->quantity,
                'discount_amount' => (float) $item->discount_amount,
                'tax_rate' => (float) ($item->product?->tax_rate ?? 0),
                'stock' => $item->product?->stockIn($heldSale->warehouse_id) ?? 0,
                'image' => $item->product?->image_url,
                'unit' => $item->product?->unit?->short_name,
            ]),
        ]);
    }

    public function destroyHeld(HeldSale $heldSale): JsonResponse
    {
        abort_unless($heldSale->user_id === auth()->id(), 403);
        $heldSale->delete();

        return response()->json(['success' => true]);
    }

    public function quickCustomer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);

        $data['customer_type'] = 'retail';
        $data['status'] = 'active';
        $data['balance'] = 0;

        $customer = Customer::create($data);

        return response()->json(['id' => $customer->id, 'name' => $customer->name, 'phone' => $customer->phone]);
    }

    public function receipt(Sale $sale)
    {
        return redirect()->route('sales.receipt', $sale);
    }
}
