<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Services\SaleService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private SaleService $saleService)
    {
    }

    public function index(Request $request): View
    {
        $sales = Sale::query()
            ->with(['customer', 'user', 'warehouse'])
            ->withCount('items')
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->search.'%';
                $query->where(fn ($q) => $q->where('invoice_no', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('phone', 'like', $term)));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('customer'), fn ($q) => $q->where('customer_id', $request->customer))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('sale_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('sale_date', '<=', $request->to))
            ->latest('sale_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('sales.index', [
            'sales' => $sales,
            'summary' => [
                'total' => (clone $sales)->getCollection()->sum('grand_total'),
                'due' => (clone $sales)->getCollection()->sum('due_amount'),
                'count' => $sales->total(),
            ],
        ]);
    }

    public function show(Sale $sale): View
    {
        $sale->load(['items.product', 'payments.paymentMethod', 'payments.user', 'customer', 'warehouse', 'user', 'returns.items.product']);

        return view('sales.show', [
            'sale' => $sale,
            'paymentMethods' => PaymentMethod::active()->get(),
            'returnableItems' => $sale->items->filter(fn ($item) => (float) $item->returned_quantity < (float) $item->quantity),
        ]);
    }

    public function invoice(Sale $sale): View
    {
        return view('sales.invoice', ['sale' => $this->loadForDocument($sale)]);
    }

    public function receipt(Sale $sale): View
    {
        return view('sales.receipt', [
            'sale' => $this->loadForDocument($sale),
            'size' => request('size', setting('receipt_size', '80')),
        ]);
    }

    public function pdf(Sale $sale)
    {
        $sale = $this->loadForDocument($sale);

        return Pdf::loadView('sales.pdf', compact('sale'))
            ->setPaper('a4')
            ->download('invoice-'.$sale->invoice_no.'.pdf');
    }

    public function recordPayment(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->saleService->recordPayment($sale, $data);
        ActivityLog::record('payment', 'sales', "Recorded payment for {$sale->invoice_no}", $sale);

        return back()->with('success', 'Payment recorded successfully.');
    }

    public function cancel(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->saleService->cancel($sale, $data['reason']);
        ActivityLog::record('cancel', 'sales', "Cancelled sale {$sale->invoice_no}", $sale);

        return redirect()->route('sales.show', $sale)->with('success', 'Sale cancelled and stock restored.');
    }

    public function export(Request $request)
    {
        $sales = Sale::with(['customer', 'user'])
            ->when($request->filled('from'), fn ($q) => $q->whereDate('sale_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('sale_date', '<=', $request->to))
            ->latest('sale_date')
            ->get();

        return response()->streamDownload(function () use ($sales) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Invoice', 'Date', 'Customer', 'Warehouse', 'Cashier', 'Subtotal', 'Discount', 'Tax', 'Total', 'Paid', 'Due', 'Payment Status', 'Status']);
            foreach ($sales as $sale) {
                fputcsv($out, [
                    $sale->invoice_no,
                    $sale->sale_date?->format('Y-m-d H:i'),
                    $sale->customer?->name ?? 'Walk-in',
                    $sale->warehouse?->name,
                    $sale->user?->name,
                    $sale->subtotal,
                    $sale->discount_amount,
                    $sale->tax_amount,
                    $sale->grand_total,
                    $sale->paid_amount,
                    $sale->due_amount,
                    $sale->payment_status,
                    $sale->status,
                ]);
            }
            fclose($out);
        }, 'sales-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function loadForDocument(Sale $sale): Sale
    {
        return $sale->load(['items.product.unit', 'payments.paymentMethod', 'customer', 'warehouse', 'user']);
    }
}
