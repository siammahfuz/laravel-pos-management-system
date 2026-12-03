@extends('layouts.app')
@section('title', 'Reports & Analytics')

@php
    $reportTypes = [
        'sales' => 'Sales Summary',
        'products' => 'Product Sales',
        'purchases' => 'Purchases',
        'stock' => 'Stock Valuation',
        'expenses' => 'Expenses',
        'dues' => 'Customer & Supplier Dues',
        'tax' => 'Tax Collected',
    ];
@endphp

@section('content')
    <x-page-header title="Reports & Analytics" :subtitle="'Period: '.$from->format('d M Y').' — '.$to->format('d M Y')">
        <x-slot:actions>
            <a href="{{ route('reports.export', request()->query()) }}" class="btn btn-light"><i class="bi bi-filetype-csv me-1"></i> CSV</a>
            <a href="{{ route('reports.pdf', request()->query()) }}" class="btn btn-light"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
            <button class="btn btn-light" onclick="window.print();return false;"><i class="bi bi-printer me-1"></i> Print</button>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-3 no-print">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Report Type</label>
                    <select name="type" class="form-select">
                        @foreach ($reportTypes as $key => $label)
                            <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">From</label>
                    <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">To</label>
                    <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Warehouse <span class="text-secondary small">(stock report)</span></label>
                    <select name="warehouse" class="form-select">
                        <option value="">All warehouses</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((int) request('warehouse') === $warehouse->id)>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-arrow-repeat me-1"></i> Run</button>
                </div>
            </form>
        </div>
    </div>

    @if ($type === 'sales' && ! empty($summary))
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl-3"><x-stat-card label="Gross Sales" :value="money((float) $summary['gross_sales'])" icon="bi-cash-stack" tone="primary" :meta="$summary['count'].' invoices'" /></div>
            <div class="col-sm-6 col-xl-3"><x-stat-card label="Collected" :value="money((float) $summary['paid'])" icon="bi-check2-circle" tone="success" /></div>
            <div class="col-sm-6 col-xl-3"><x-stat-card label="Outstanding Due" :value="money((float) $summary['due'])" icon="bi-exclamation-circle" tone="warning" /></div>
            <div class="col-sm-6 col-xl-3"><x-stat-card label="Gross Profit" :value="money((float) $summary['profit'])" icon="bi-graph-up-arrow" tone="purple" :meta="'Cost '.money((float) $summary['cost'])" /></div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-bar-chart-line me-1 text-primary"></i> Daily Sales &amp; Profit</div>
                    <div class="card-body">
                        @if (count($chart['labels'] ?? []))
                            <div class="chart-box"><canvas id="reportSalesChart" height="120"></canvas></div>
                        @else
                            <x-empty-state icon="bi-bar-chart" title="No sales in this period" />
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">Financial Breakdown</div>
                    <div class="card-body">
                        <table class="table table-sm mb-0">
                            <tr><td class="text-secondary">Tax Collected</td><td class="text-end">{{ money((float) $summary['tax']) }}</td></tr>
                            <tr><td class="text-secondary">Discounts Given</td><td class="text-end">{{ money((float) $summary['discount']) }}</td></tr>
                            <tr><td class="text-secondary">Shipping</td><td class="text-end">{{ money((float) $summary['shipping']) }}</td></tr>
                            <tr><td class="text-secondary">Purchases</td><td class="text-end">{{ money((float) $summary['purchases']) }}</td></tr>
                            <tr><td class="text-secondary">Expenses</td><td class="text-end text-danger">{{ money((float) $summary['expenses']) }}</td></tr>
                            <tr><td class="text-secondary">Other Income</td><td class="text-end text-success">{{ money((float) $summary['incomes']) }}</td></tr>
                            <tr class="border-top"><td class="fw-bold">Net Profit</td><td class="text-end fw-bold">{{ money((float) $summary['profit'] - (float) $summary['expenses'] + (float) $summary['incomes']) }}</td></tr>
                            <tr><td class="text-secondary">Cancelled Invoices</td><td class="text-end">{{ $summary['cancelled'] }}</td></tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($type === 'stock')
        @php
            $stockCost = $rows->sum('stock_cost');
            $stockRetail = $rows->sum('stock_retail');
        @endphp
        <div class="row g-3 mb-3">
            <div class="col-sm-4"><x-stat-card label="Stock Lines" :value="number_format($rows->count())" icon="bi-boxes" tone="primary" /></div>
            <div class="col-sm-4"><x-stat-card label="Cost Value" :value="money((float) $stockCost)" icon="bi-cash-stack" tone="info" /></div>
            <div class="col-sm-4"><x-stat-card label="Retail Value" :value="money((float) $stockRetail)" icon="bi-tags" tone="success" /></div>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            {{ $reportTypes[$type] ?? 'Report' }}
        </div>
        <div class="table-responsive">
            @if ($type === 'sales' || $type === 'products')
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Product</th><th>SKU</th><th>Category</th><th class="text-end">Qty Sold</th><th class="text-end">Revenue</th><th class="text-end">Cost</th><th class="text-end">Profit</th></tr></thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row->name }}</td>
                                <td class="small text-secondary">{{ $row->sku }}</td>
                                <td>{{ $row->category ?? '—' }}</td>
                                <td class="text-end">{{ number_format((float) $row->quantity, 2) }}</td>
                                <td class="text-end">{{ money((float) $row->revenue) }}</td>
                                <td class="text-end">{{ money((float) $row->cost) }}</td>
                                <td class="text-end fw-semibold {{ (float) $row->revenue - (float) $row->cost >= 0 ? 'text-success' : 'text-danger' }}">{{ money((float) $row->revenue - (float) $row->cost) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><x-empty-state icon="bi-box" title="No product sales in this period" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif ($type === 'purchases')
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Product</th><th>SKU</th><th>Supplier</th><th class="text-end">Quantity</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row->name }}</td>
                                <td class="small text-secondary">{{ $row->sku }}</td>
                                <td>{{ $row->supplier }}</td>
                                <td class="text-end">{{ number_format((float) $row->quantity, 2) }}</td>
                                <td class="text-end fw-semibold">{{ money((float) $row->total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-empty-state icon="bi-box-seam" title="No purchases in this period" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif ($type === 'stock')
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Product</th><th>SKU</th><th>Warehouse</th><th>Category</th><th class="text-end">Quantity</th><th class="text-end">Min</th><th class="text-end">Cost Value</th><th class="text-end">Retail Value</th></tr></thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row->name }}</td>
                                <td class="small text-secondary">{{ $row->sku }}</td>
                                <td>{{ $row->warehouse }}</td>
                                <td>{{ $row->category ?? '—' }}</td>
                                <td class="text-end {{ (float) $row->quantity <= 0 ? 'text-danger fw-semibold' : ((float) $row->quantity <= (float) $row->min_stock ? 'text-warning fw-semibold' : '') }}">{{ number_format((float) $row->quantity, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $row->min_stock, 2) }}</td>
                                <td class="text-end">{{ money((float) $row->stock_cost) }}</td>
                                <td class="text-end">{{ money((float) $row->stock_retail) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8"><x-empty-state icon="bi-stack" title="No stock records" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif ($type === 'expenses')
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Reference</th><th>Date</th><th>Category</th><th>Method</th><th>Note</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row->reference_no }}</td>
                                <td class="small">{{ $row->expense_date?->format('d M Y') }}</td>
                                <td>{{ $row->category?->name }}</td>
                                <td>{{ $row->paymentMethod?->name ?? '—' }}</td>
                                <td class="small text-secondary">{{ \Illuminate\Support\Str::limit($row->note, 50) }}</td>
                                <td class="text-end fw-semibold text-danger">{{ money((float) $row->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-empty-state icon="bi-wallet2" title="No expenses in this period" /></td></tr>
                        @endforelse
                    </tbody>
                    @if ($rows->count())
                        <tfoot><tr class="border-top"><td colspan="5" class="text-end fw-bold">Total</td><td class="text-end fw-bold">{{ money((float) $rows->sum('amount')) }}</td></tr></tfoot>
                    @endif
                </table>
            @elseif ($type === 'dues')
                <div class="row g-0">
                    <div class="col-lg-6 border-end">
                        <div class="card-header border-0"><i class="bi bi-people me-1 text-primary"></i> Customer Receivables</div>
                        <table class="table table-hover align-middle mb-0">
                            <thead><tr><th>Customer</th><th>Phone</th><th class="text-end">Due</th></tr></thead>
                            <tbody>
                                @forelse ($customers as $customer)
                                    <tr>
                                        <td class="fw-semibold">{{ $customer->name }}</td>
                                        <td class="small">{{ $customer->phone ?? '—' }}</td>
                                        <td class="text-end fw-semibold text-danger">{{ money((float) $customer->balance) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-secondary py-4">No customer dues.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="col-lg-6">
                        <div class="card-header border-0"><i class="bi bi-truck me-1 text-primary"></i> Supplier Payables</div>
                        <table class="table table-hover align-middle mb-0">
                            <thead><tr><th>Supplier</th><th>Phone</th><th class="text-end">Payable</th></tr></thead>
                            <tbody>
                                @forelse ($suppliers as $supplier)
                                    <tr>
                                        <td class="fw-semibold">{{ $supplier->name }}</td>
                                        <td class="small">{{ $supplier->phone ?? '—' }}</td>
                                        <td class="text-end fw-semibold text-danger">{{ money((float) $supplier->balance) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-secondary py-4">No supplier dues.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @elseif ($type === 'tax')
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Invoice</th><th>Date</th><th class="text-end">Subtotal</th><th class="text-end">Tax</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row->invoice_no }}</td>
                                <td class="small">{{ $row->sale_date?->format('d M Y') }}</td>
                                <td class="text-end">{{ money((float) $row->subtotal) }}</td>
                                <td class="text-end">{{ money((float) $row->tax_amount) }}</td>
                                <td class="text-end fw-semibold">{{ money((float) $row->grand_total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-empty-state icon="bi-percent" title="No tax collected in this period" /></td></tr>
                        @endforelse
                    </tbody>
                    @if ($rows->count())
                        <tfoot><tr class="border-top"><td colspan="3" class="text-end fw-bold">Totals</td><td class="text-end fw-bold">{{ money((float) $rows->sum('tax_amount')) }}</td><td class="text-end fw-bold">{{ money((float) $rows->sum('grand_total')) }}</td></tr></tfoot>
                    @endif
                </table>
            @else
                <x-empty-state icon="bi-graph-up" title="Select a report" message="Choose a report type and period above." />
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    @if ($type === 'sales' && count($chart['labels'] ?? []))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const money = window.posFormatMoney;
                new Chart(document.getElementById('reportSalesChart'), {
                    type: 'bar',
                    data: {
                        labels: @json($chart['labels']),
                        datasets: [
                            { label: 'Sales', data: @json($chart['totals']), backgroundColor: 'rgba(79,70,229,0.75)', borderRadius: 6, maxBarThickness: 30 },
                            { label: 'Profit', data: @json($chart['profits']), type: 'line', borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.15)', fill: true, tension: 0.35, pointRadius: 3 },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: (c) => `${c.dataset.label}: ${money(c.parsed.y)}` } } },
                        scales: { y: { beginAtZero: true, ticks: { callback: (v) => money(v) } } },
                    },
                });
            });
        </script>
    @endif
@endpush
