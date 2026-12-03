<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\StockService;
use App\Support\DocumentNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockTransferController extends Controller
{
    public function __construct(private StockService $stockService)
    {
    }

    public function index(Request $request): View
    {
        $transfers = StockTransfer::query()
            ->with(['fromWarehouse', 'toWarehouse', 'user'])
            ->withCount('items')
            ->when($request->filled('search'), fn ($q) => $q->where('reference_no', 'like', '%'.$request->search.'%'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('transferred_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('stock-transfers.index', compact('transfers'));
    }

    public function create(): View
    {
        return view('stock-transfers.create', [
            'warehouses' => Warehouse::active()->orderBy('name')->get(),
            'products' => Product::active()->orderBy('name')->get(['id', 'name', 'sku', 'purchase_price']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_warehouse_id' => ['required', 'exists:warehouses,id'],
            'to_warehouse_id' => ['required', 'different:from_warehouse_id', 'exists:warehouses,id'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
        ]);

        $transfer = DB::transaction(function () use ($data) {
            $transfer = StockTransfer::create([
                'reference_no' => DocumentNumber::generate('stock-transfer', 'TRF'),
                'from_warehouse_id' => $data['from_warehouse_id'],
                'to_warehouse_id' => $data['to_warehouse_id'],
                'user_id' => auth()->id(),
                'status' => 'completed',
                'note' => $data['note'] ?? null,
                'transferred_at' => now(),
            ]);

            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $quantity = (float) $item['quantity'];
                $unitCost = (float) $product->purchase_price;
                $available = (float) WarehouseStock::where('warehouse_id', $data['from_warehouse_id'])
                    ->where('product_id', $product->id)
                    ->value('quantity');

                if ($available < $quantity) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => "Insufficient stock for {$product->name} in the source warehouse. Available: {$available}.",
                    ]);
                }

                $transfer->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                ]);

                $this->stockService->decrease(
                    (int) $data['from_warehouse_id'], $product->id, $quantity,
                    'transfer_out', $transfer, $unitCost,
                    "Transfer {$transfer->reference_no} to warehouse #{$data['to_warehouse_id']}"
                );

                $this->stockService->increase(
                    (int) $data['to_warehouse_id'], $product->id, $quantity,
                    'transfer_in', $transfer, $unitCost,
                    "Transfer {$transfer->reference_no} from warehouse #{$data['from_warehouse_id']}"
                );
            }

            return $transfer;
        });

        ActivityLog::record('create', 'stock-transfers', "Created stock transfer {$transfer->reference_no}", $transfer);

        return redirect()->route('stock-transfers.show', $transfer)->with('success', 'Stock transferred successfully.');
    }

    public function show(StockTransfer $stockTransfer): View
    {
        return view('stock-transfers.show', [
            'transfer' => $stockTransfer->load(['items.product', 'fromWarehouse', 'toWarehouse', 'user', 'approver']),
        ]);
    }

    public function destroy(StockTransfer $stockTransfer): RedirectResponse
    {
        if ($stockTransfer->status !== 'pending') {
            return back()->with('error', 'Completed transfers cannot be deleted. Reverse them with a new transfer.');
        }

        $stockTransfer->delete();
        ActivityLog::record('delete', 'stock-transfers', "Deleted transfer {$stockTransfer->reference_no}", $stockTransfer);

        return redirect()->route('stock-transfers.index')->with('success', 'Transfer deleted.');
    }
}
