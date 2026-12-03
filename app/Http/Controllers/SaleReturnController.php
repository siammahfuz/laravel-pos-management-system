<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Services\SaleReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleReturnController extends Controller
{
    public function __construct(private SaleReturnService $returnService)
    {
    }

    public function index(Request $request): View
    {
        $returns = SaleReturn::query()
            ->with(['sale', 'customer', 'user'])
            ->withCount('items')
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->search.'%';
                $query->where(fn ($q) => $q->where('return_no', 'like', $term)
                    ->orWhereHas('sale', fn ($s) => $s->where('invoice_no', 'like', $term))
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)));
            })
            ->when($request->filled('from'), fn ($q) => $q->whereDate('return_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('return_date', '<=', $request->to))
            ->latest('return_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('sale-returns.index', [
            'returns' => $returns,
            'totalRefunded' => SaleReturn::sum('refund_amount'),
        ]);
    }

    public function create(Request $request): View
    {
        $sale = null;

        if ($request->filled('sale')) {
            $sale = Sale::with(['items.product', 'customer', 'warehouse'])
                ->whereIn('status', ['completed', 'returned'])
                ->findOrFail($request->sale);
        }

        return view('sale-returns.create', [
            'sale' => $sale,
            'sales' => Sale::with('customer')->where('status', 'completed')->latest('sale_date')->limit(100)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sale_id' => ['required', 'exists:sales,id'],
            'return_date' => ['nullable', 'date'],
            'refund_method' => ['required', 'in:cash,card,mobile_banking,bank_transfer,credit'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sale_item_id' => ['required', 'exists:sale_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
        ]);

        $sale = Sale::findOrFail($data['sale_id']);
        $return = $this->returnService->create($sale, $data, $data['items']);

        ActivityLog::record('create', 'sale-returns', "Processed return {$return->return_no}", $return);

        return redirect()->route('sale-returns.show', $return)->with('success', 'Sales return processed and stock restored.');
    }

    public function show(SaleReturn $saleReturn): View
    {
        return view('sale-returns.show', [
            'return' => $saleReturn->load(['items.product', 'sale', 'customer', 'warehouse', 'user']),
        ]);
    }

    public function export()
    {
        $returns = SaleReturn::with(['sale', 'customer'])->latest('return_date')->get();

        return response()->streamDownload(function () use ($returns) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Return No', 'Date', 'Invoice', 'Customer', 'Refund Amount', 'Method', 'Reason']);
            foreach ($returns as $return) {
                fputcsv($out, [
                    $return->return_no,
                    $return->return_date?->format('Y-m-d H:i'),
                    $return->sale?->invoice_no,
                    $return->customer?->name ?? 'Walk-in',
                    $return->refund_amount,
                    $return->refund_method,
                    $return->reason,
                ]);
            }
            fclose($out);
        }, 'sale-returns-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
