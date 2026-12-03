<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Services\PurchaseReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseReturnController extends Controller
{
    public function __construct(private PurchaseReturnService $returnService)
    {
    }

    public function index(Request $request): View
    {
        $returns = PurchaseReturn::query()
            ->with(['purchase', 'supplier', 'user'])
            ->withCount('items')
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->search.'%';
                $query->where(fn ($q) => $q->where('return_no', 'like', $term)
                    ->orWhereHas('purchase', fn ($p) => $p->where('reference_no', 'like', $term))
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', $term)));
            })
            ->when($request->filled('from'), fn ($q) => $q->whereDate('return_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('return_date', '<=', $request->to))
            ->latest('return_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('purchase-returns.index', [
            'returns' => $returns,
            'totalRefunded' => PurchaseReturn::sum('refund_amount'),
        ]);
    }

    public function create(Request $request): View
    {
        $purchase = null;

        if ($request->filled('purchase')) {
            $purchase = Purchase::with(['items.product', 'supplier', 'warehouse'])->findOrFail($request->purchase);
        }

        return view('purchase-returns.create', [
            'purchase' => $purchase,
            'purchases' => Purchase::with('supplier')->where('status', 'received')->latest('purchase_date')->limit(100)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'purchase_id' => ['required', 'exists:purchases,id'],
            'return_date' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_item_id' => ['required', 'exists:purchase_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
        ]);

        $purchase = Purchase::findOrFail($data['purchase_id']);
        $return = $this->returnService->create($purchase, $data, $data['items']);

        ActivityLog::record('create', 'purchase-returns', "Processed purchase return {$return->return_no}", $return);

        return redirect()->route('purchase-returns.show', $return)->with('success', 'Purchase return processed and stock adjusted.');
    }

    public function show(PurchaseReturn $purchaseReturn): View
    {
        return view('purchase-returns.show', [
            'return' => $purchaseReturn->load(['items.product', 'purchase', 'supplier', 'warehouse', 'user']),
        ]);
    }

    public function export()
    {
        $returns = PurchaseReturn::with(['purchase', 'supplier'])->latest('return_date')->get();

        return response()->streamDownload(function () use ($returns) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Return No', 'Date', 'Purchase', 'Supplier', 'Refund Amount', 'Reason']);
            foreach ($returns as $return) {
                fputcsv($out, [
                    $return->return_no,
                    $return->return_date?->format('Y-m-d H:i'),
                    $return->purchase?->reference_no,
                    $return->supplier?->name,
                    $return->refund_amount,
                    $return->reason,
                ]);
            }
            fclose($out);
        }, 'purchase-returns-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
