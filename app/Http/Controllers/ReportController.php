<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports)
    {
    }

    public function index(Request $request): View
    {
        $type = $request->input('type', 'sales');
        [$from, $to] = $this->reports->range($request->input('from'), $request->input('to'));

        return view('reports.index', array_merge([
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'warehouses' => Warehouse::orderBy('name')->get(),
        ], $this->payload($type, $from, $to, $request)));
    }

    public function export(Request $request)
    {
        $type = $request->input('type', 'sales');
        [$from, $to] = $this->reports->range($request->input('from'), $request->input('to'));
        $payload = $this->payload($type, $from, $to, $request);

        [$headers, $rows] = $this->csvData($type, $payload);

        $filename = 'report-'.$type.'-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(Request $request)
    {
        $type = $request->input('type', 'sales');
        [$from, $to] = $this->reports->range($request->input('from'), $request->input('to'));
        $payload = $this->payload($type, $from, $to, $request);
        [$headers, $rows] = $this->csvData($type, $payload);

        return Pdf::loadView('reports.pdf', [
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'headers' => $headers,
            'rows' => $rows,
            'summary' => $payload['summary'] ?? null,
        ])->setPaper('a4', 'landscape')->download('report-'.$type.'.pdf');
    }

    private function payload(string $type, $from, $to, Request $request): array
    {
        return match ($type) {
            'sales' => [
                'summary' => $this->reports->salesSummary($from, $to),
                'chart' => $this->reports->dailySales($from, $to),
                'rows' => $this->reports->salesSummary($from, $to) ? $this->reports->productSales($from, $to, 50) : collect(),
            ],
            'products' => ['rows' => $this->reports->productSales($from, $to)],
            'purchases' => ['rows' => $this->reports->purchaseReport($from, $to)],
            'stock' => ['rows' => $this->reports->stockReport($request->input('warehouse'))],
            'expenses' => ['rows' => $this->reports->expenseReport($from, $to)],
            'dues' => [
                'customers' => $this->reports->customerDues(),
                'suppliers' => $this->reports->supplierDues(),
            ],
            'tax' => ['rows' => $this->reports->taxReport($from, $to)],
            default => [],
        };
    }

    private function csvData(string $type, array $payload): array
    {
        return match ($type) {
            'sales', 'products' => [
                ['Product', 'SKU', 'Category', 'Quantity Sold', 'Revenue', 'Cost', 'Profit'],
                $payload['rows']->map(fn ($row) => [
                    $row->name, $row->sku, $row->category ?? '-', $row->quantity, $row->revenue, $row->cost,
                    round((float) $row->revenue - (float) $row->cost, 2),
                ])->all(),
            ],
            'purchases' => [
                ['Product', 'SKU', 'Supplier', 'Quantity', 'Total'],
                $payload['rows']->map(fn ($row) => [$row->name, $row->sku, $row->supplier, $row->quantity, $row->total])->all(),
            ],
            'stock' => [
                ['Product', 'SKU', 'Category', 'Warehouse', 'Quantity', 'Min Stock', 'Cost Value', 'Retail Value'],
                $payload['rows']->map(fn ($row) => [
                    $row->name, $row->sku, $row->category ?? '-', $row->warehouse, $row->quantity,
                    $row->min_stock, $row->stock_cost, $row->stock_retail,
                ])->all(),
            ],
            'expenses' => [
                ['Reference', 'Date', 'Category', 'Amount', 'Method', 'Note'],
                $payload['rows']->map(fn ($row) => [
                    $row->reference_no, $row->expense_date?->format('Y-m-d'), $row->category?->name,
                    $row->amount, $row->paymentMethod?->name, $row->note,
                ])->all(),
            ],
            'dues' => [
                ['Type', 'Name', 'Phone', 'Balance'],
                collect($payload['customers'])->map(fn ($row) => ['Customer', $row->name, $row->phone, $row->balance])
                    ->merge(collect($payload['suppliers'])->map(fn ($row) => ['Supplier', $row->name, $row->phone, $row->balance]))
                    ->all(),
            ],
            'tax' => [
                ['Invoice', 'Date', 'Subtotal', 'Tax', 'Total'],
                $payload['rows']->map(fn ($row) => [
                    $row->invoice_no, $row->sale_date?->format('Y-m-d'), $row->subtotal, $row->tax_amount, $row->grand_total,
                ])->all(),
            ],
            default => [['No data'], []],
        };
    }
}
