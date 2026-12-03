@extends('layouts.app')
@section('title', 'Sales')

@section('content')
    <x-page-header title="Sales" subtitle="Invoices, payments and returns">
        <x-slot:actions>
            @can('pos.access')
                <a href="{{ route('pos.index') }}" class="btn btn-primary"><i class="bi bi-basket3 me-1"></i> New Sale</a>
            @endcan
            @can('sales.view')
                <a href="{{ route('sales.export', request()->query()) }}" class="btn btn-light"><i class="bi bi-download me-1"></i> Export</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-3">
        <div class="col-sm-4"><x-stat-card label="Invoices" :value="number_format($summary['count'])" icon="bi-receipt" tone="primary" /></div>
        <div class="col-sm-4"><x-stat-card label="Total Value" :value="money((float) $summary['total'])" icon="bi-cash-stack" tone="success" /></div>
        <div class="col-sm-4"><x-stat-card label="Outstanding Due" :value="money((float) $summary['due'])" icon="bi-exclamation-circle" tone="warning" /></div>
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Invoice or customer">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Payment</label>
                    <select name="payment_status" class="form-select">
                        <option value="">All</option>
                        <option value="paid" @selected(request('payment_status') === 'paid')>Paid</option>
                        <option value="partial" @selected(request('payment_status') === 'partial')>Partial</option>
                        <option value="unpaid" @selected(request('payment_status') === 'unpaid')>Unpaid</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">From</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">To</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control">
                </div>
                <div class="col-md-1 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Invoice</th><th>Customer</th><th>Cashier</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Due</th><th>Payment</th><th>Status</th><th class="text-end">Date</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr>
                            <td>
                                <a href="{{ route('sales.show', $sale) }}" class="fw-semibold">{{ $sale->invoice_no }}</a>
                                <div class="text-secondary" style="font-size:.72rem;">{{ $sale->items_count }} items · {{ $sale->warehouse?->name }}</div>
                            </td>
                            <td>{{ $sale->customer?->name ?? 'Walk-in' }}</td>
                            <td>{{ $sale->user?->name }}</td>
                            <td class="text-end fw-semibold">{{ money((float) $sale->grand_total) }}</td>
                            <td class="text-end">{{ money((float) $sale->paid_amount) }}</td>
                            <td class="text-end {{ (float) $sale->due_amount > 0 ? 'text-danger' : '' }}">{{ money((float) $sale->due_amount) }}</td>
                            <td><x-status-badge :status="$sale->payment_status" /></td>
                            <td><x-status-badge :status="$sale->status" /></td>
                            <td class="text-end small text-secondary">{{ $sale->sale_date?->format('d M Y H:i') }}</td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('sales.show', $sale) }}" class="btn btn-light" title="View"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="btn btn-light" title="Receipt"><i class="bi bi-printer"></i></a>
                                    <a href="{{ route('sales.pdf', $sale) }}" class="btn btn-light" title="PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10"><x-empty-state icon="bi-receipt" title="No sales found" message="Completed sales appear here." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($sales->hasPages())<div class="card-body border-top">{{ $sales->links() }}</div>@endif
    </div>
@endsection
