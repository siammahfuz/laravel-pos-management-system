@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <x-page-header title="Dashboard" subtitle="Live business overview for {{ now()->format('l, d F Y') }}">
        <x-slot:actions>
            @can('pos.access')
                <a href="{{ route('pos.index') }}" class="btn btn-primary"><i class="bi bi-basket3 me-1"></i> Open POS</a>
            @endcan
            @can('reports.view')
                <a href="{{ route('reports.index') }}" class="btn btn-light"><i class="bi bi-graph-up-arrow me-1"></i> View Reports</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Today's Sales" value="{{ money((float) $stats['today_sales']) }}" icon="bi-cash-stack" tone="primary"
                          :meta="$stats['today_transactions'].' transactions today'" :href="route('sales.index')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="This Month" value="{{ money((float) $stats['month_sales']) }}" icon="bi-calendar3" tone="success"
                          :meta="'Total revenue '.money((float) $stats['total_revenue'])" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Gross Profit" value="{{ money((float) $stats['total_profit']) }}" icon="bi-graph-up-arrow" tone="purple"
                          :meta="'Total expenses '.money((float) $stats['total_expenses'])" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Receivables" value="{{ money((float) $stats['receivable']) }}" icon="bi-arrow-down-circle" tone="warning"
                          :meta="'Payables '.money((float) $stats['payable'])" :href="route('customers.index', ['due' => 'yes'])" />
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Inventory Value" value="{{ money((float) $stats['inventory_cost']) }}" icon="bi-boxes" tone="info"
                          :meta="number_format((float) $stats['total_stock_units'], 2).' units in stock'" :href="route('inventory.index')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Low Stock" value="{{ $stats['low_stock'] }}" icon="bi-exclamation-triangle" tone="warning"
                          :meta="$stats['out_of_stock'].' products out of stock'" :href="route('inventory.index', ['stock' => 'low'])" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Products" value="{{ number_format($stats['total_products']) }}" icon="bi-box" tone="primary"
                          :meta="$stats['total_categories'].' categories'" :href="route('products.index')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Customers" value="{{ number_format($stats['total_customers']) }}" icon="bi-people" tone="success"
                          :meta="$stats['total_suppliers'].' suppliers'" :href="route('customers.index')" />
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-bar-chart-line me-1 text-primary"></i> Sales &amp; Profit — {{ now()->year }}</span>
                    <span class="small text-secondary">Monthly</span>
                </div>
                <div class="card-body">
                    <div class="chart-box"><canvas id="salesChart" height="120"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-pie-chart me-1 text-primary"></i> Category Revenue</div>
                <div class="card-body">
                    @if (count($categoryStats['labels']))
                        <div class="chart-box"><canvas id="categoryChart" height="220"></canvas></div>
                    @else
                        <x-empty-state icon="bi-pie-chart" title="No sales data yet" message="Category revenue appears after your first sale." />
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-receipt me-1 text-primary"></i> Recent Sales</span>
                    @can('sales.view')
                        <a href="{{ route('sales.index') }}" class="small fw-semibold">View all</a>
                    @endcan
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr><th>Invoice</th><th>Customer</th><th>Total</th><th>Payment</th><th class="text-end">Date</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($recentSales as $sale)
                                <tr>
                                    <td>
                                        @can('sales.view')
                                            <a href="{{ route('sales.show', $sale) }}" class="fw-semibold">{{ $sale->invoice_no }}</a>
                                        @else
                                            <span class="fw-semibold">{{ $sale->invoice_no }}</span>
                                        @endcan
                                    </td>
                                    <td>{{ $sale->customer?->name ?? 'Walk-in' }}</td>
                                    <td class="fw-semibold">{{ money((float) $sale->grand_total) }}</td>
                                    <td><x-status-badge :status="$sale->payment_status" /></td>
                                    <td class="text-end text-secondary small">{{ $sale->sale_date?->format('d M, H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><x-empty-state icon="bi-receipt" title="No sales yet" message="Start selling from the POS terminal." /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-trophy me-1 text-primary"></i> Top Products (30 days)</div>
                <div class="card-body">
                    @forelse ($topProducts as $product)
                        <div class="d-flex align-items-center gap-2 py-2 {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color: var(--pos-border) !important;">
                            <span class="soft-primary rounded-2 d-grid" style="width:34px;height:34px;place-items:center;">
                                <i class="bi bi-box"></i>
                            </span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold text-truncate small">{{ $product->name }}</div>
                                <div class="text-secondary" style="font-size:.72rem;">{{ $product->sku }}</div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold small">{{ number_format((float) $product->sold_quantity, 2) }}</div>
                                <div class="text-secondary" style="font-size:.72rem;">{{ money((float) $product->revenue) }}</div>
                            </div>
                        </div>
                    @empty
                        <x-empty-state icon="bi-box" title="No product sales yet" />
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-credit-card me-1 text-primary"></i> Payment Methods</div>
                <div class="card-body">
                    @if (count($paymentStats['labels']))
                        <div class="chart-box" style="min-height:180px;"><canvas id="paymentChart" height="150"></canvas></div>
                    @else
                        <x-empty-state icon="bi-credit-card" title="No payments recorded" />
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const money = window.posFormatMoney;
            const primary = '#4f46e5';

            new Chart(document.getElementById('salesChart'), {
                type: 'bar',
                data: {
                    labels: @json($monthly['labels']),
                    datasets: [
                        {
                            label: 'Sales',
                            data: @json($monthly['totals']),
                            backgroundColor: 'rgba(79,70,229,0.75)',
                            borderRadius: 6,
                            maxBarThickness: 26,
                        },
                        {
                            label: 'Profit',
                            data: @json($monthly['profits']),
                            type: 'line',
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16,185,129,0.15)',
                            fill: true,
                            tension: 0.35,
                            pointRadius: 3,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: (c) => `${c.dataset.label}: ${money(c.parsed.y)}` } } },
                    scales: { y: { beginAtZero: true, ticks: { callback: (v) => money(v) } } },
                },
            });

            const categoryCanvas = document.getElementById('categoryChart');
            if (categoryCanvas) {
                new Chart(categoryCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: @json($categoryStats['labels']),
                        datasets: [{ data: @json($categoryStats['totals']), backgroundColor: ['#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#06b6d4', '#a855f7'], borderWidth: 0 }],
                    },
                    options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } },
                });
            }

            const paymentCanvas = document.getElementById('paymentChart');
            if (paymentCanvas) {
                new Chart(paymentCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: @json($paymentStats['labels']),
                        datasets: [{ data: @json($paymentStats['totals']), backgroundColor: ['#4f46e5', '#10b981', '#f59e0b', '#06b6d4', '#a855f7'], borderWidth: 0 }],
                    },
                    options: { responsive: true, maintainAspectRatio: false, cutout: '60%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } },
                });
            }
        });
    </script>
@endpush
