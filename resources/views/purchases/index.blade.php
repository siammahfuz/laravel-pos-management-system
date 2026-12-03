@extends('layouts.app')
@section('title', 'Purchases')

@section('content')
    <x-page-header title="Purchases" subtitle="Supplier orders, stock receiving and payables">
        <x-slot:actions>
            @can('purchases.create')
                <a href="{{ route('purchases.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> New Purchase</a>
            @endcan
            <a href="{{ route('purchases.export', request()->query()) }}" class="btn btn-light"><i class="bi bi-download me-1"></i> Export</a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-3">
        <div class="col-sm-4"><x-stat-card label="Purchase Orders" :value="number_format($summary['count'])" icon="bi-box-seam" tone="primary" /></div>
        <div class="col-sm-4"><x-stat-card label="Total Value" :value="money((float) $summary['total'])" icon="bi-cash-stack" tone="success" /></div>
        <div class="col-sm-4"><x-stat-card label="Outstanding Payable" :value="money((float) $summary['due'])" icon="bi-exclamation-circle" tone="warning" /></div>
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Reference or supplier">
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
                <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
                <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('purchases.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Reference</th><th>Supplier</th><th>Warehouse</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Due</th><th>Payment</th><th class="text-end">Date</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td>
                                <a href="{{ route('purchases.show', $purchase) }}" class="fw-semibold">{{ $purchase->reference_no }}</a>
                                <div class="text-secondary" style="font-size:.72rem;">{{ $purchase->items_count }} items</div>
                            </td>
                            <td>{{ $purchase->supplier?->name }}</td>
                            <td>{{ $purchase->warehouse?->name }}</td>
                            <td class="text-end fw-semibold">{{ money((float) $purchase->grand_total) }}</td>
                            <td class="text-end">{{ money((float) $purchase->paid_amount) }}</td>
                            <td class="text-end {{ (float) $purchase->due_amount > 0 ? 'text-danger' : '' }}">{{ money((float) $purchase->due_amount) }}</td>
                            <td><x-status-badge :status="$purchase->payment_status" /></td>
                            <td class="text-end small text-secondary">{{ $purchase->purchase_date?->format('d M Y H:i') }}</td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-light" title="View"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('purchases.pdf', $purchase) }}" class="btn btn-light" title="PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><x-empty-state icon="bi-box-seam" title="No purchases found" message="Record your first purchase to add stock." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($purchases->hasPages())<div class="card-body border-top">{{ $purchases->links() }}</div>@endif
    </div>
@endsection
