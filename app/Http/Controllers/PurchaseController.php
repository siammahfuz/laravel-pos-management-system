<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\PurchaseService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __construct(private PurchaseService $purchaseService)
    {
    }

    public function index(Request $request): View
    {
        $purchases = Purchase::query()
            ->with(['supplier', 'user', 'warehouse'])
            ->withCount('items')
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->search.'%';
                $query->where(fn ($q) => $q->where('reference_no', 'like', $term)
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', $term)->orWhere('company_name', 'like', $term)));
            })
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('supplier'), fn ($q) => $q->where('supplier_id', $request->supplier))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('purchase_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('purchase_date', '<=', $request->to))
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('purchases.index', [
            'purchases' => $purchases,
            'summary' => [
                'total' => (clone $purchases)->getCollection()->sum('grand_total'),
                'due' => (clone $purchases)->getCollection()->sum('due_amount'),
                'count' => $purchases->total(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('purchases.create', [
            'suppliers' => Supplier::active()->orderBy('name')->get(),
            'warehouses' => Warehouse::active()->orderBy('name')->get(),
            'paymentMethods' => PaymentMethod::active()->get(),
            'products' => Product::active()->orderBy('name')->get(['id', 'name', 'sku', 'barcode', 'purchase_price', 'selling_price', 'tax_rate']),
            'selectedSupplier' => $request->supplier,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'purchase_date' => ['nullable', 'date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'shipping_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method_id' => ['nullable', 'required_if:paid_amount,>0', 'exists:payment_methods,id'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
            'client_token' => ['required', 'string', 'min:8'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $purchase = $this->purchaseService->create($data, $data['items']);
        ActivityLog::record('create', 'purchases', "Created purchase {$purchase->reference_no}", $purchase);

        return redirect()->route('purchases.show', $purchase)->with('success', 'Purchase recorded and stock updated.');
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['items.product.unit', 'payments.paymentMethod', 'supplier', 'warehouse', 'user', 'returns.items.product']);

        return view('purchases.show', [
            'purchase' => $purchase,
            'paymentMethods' => PaymentMethod::active()->get(),
            'returnableItems' => $purchase->items->filter(fn ($item) => (float) $item->returned_quantity < (float) $item->quantity),
        ]);
    }

    public function pdf(Purchase $purchase)
    {
        $purchase->load(['items.product.unit', 'payments.paymentMethod', 'supplier', 'warehouse', 'user']);

        return Pdf::loadView('purchases.pdf', compact('purchase'))
            ->setPaper('a4')
            ->download('purchase-'.$purchase->reference_no.'.pdf');
    }

    public function recordPayment(Request $request, Purchase $purchase): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->purchaseService->recordPayment($purchase, $data);
        ActivityLog::record('payment', 'purchases', "Recorded payment for {$purchase->reference_no}", $purchase);

        return back()->with('success', 'Supplier payment recorded successfully.');
    }

    public function export(Request $request)
    {
        $purchases = Purchase::with(['supplier', 'user'])
            ->when($request->filled('from'), fn ($q) => $q->whereDate('purchase_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('purchase_date', '<=', $request->to))
            ->latest('purchase_date')
            ->get();

        return response()->streamDownload(function () use ($purchases) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Reference', 'Date', 'Supplier', 'Warehouse', 'Subtotal', 'Discount', 'Tax', 'Total', 'Paid', 'Due', 'Payment Status']);
            foreach ($purchases as $purchase) {
                fputcsv($out, [
                    $purchase->reference_no,
                    $purchase->purchase_date?->format('Y-m-d H:i'),
                    $purchase->supplier?->name,
                    $purchase->warehouse?->name,
                    $purchase->subtotal,
                    $purchase->discount_amount,
                    $purchase->tax_amount,
                    $purchase->grand_total,
                    $purchase->paid_amount,
                    $purchase->due_amount,
                    $purchase->payment_status,
                ]);
            }
            fclose($out);
        }, 'purchases-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
