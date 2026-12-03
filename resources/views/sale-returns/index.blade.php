@extends('layouts.app')
@section('title', 'Sales Returns')

@section('content')
    <x-page-header title="Sales Returns" subtitle="Refunds and stock restorations against completed invoices">
        <x-slot:actions>
            <a href="{{ route('sale-returns.export') }}" class="btn btn-light"><i class="bi bi-download me-1"></i> Export</a>
            @can('sales.returns')
                <a href="{{ route('sale-returns.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> New Return</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Return no, invoice or customer">
                </div>
                <div class="col-md-3">
                    <label class="form-label">From</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">To</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('sale-returns.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Return No</th><th>Invoice</th><th>Customer</th><th class="text-end">Items</th><th class="text-end">Refund</th><th>Method</th><th>Status</th><th class="text-end">Date</th><th class="text-end"></th></tr></thead>
                <tbody>
                    @forelse ($returns as $return)
                        <tr>
                            <td><a href="{{ route('sale-returns.show', $return) }}" class="fw-semibold">{{ $return->return_no }}</a></td>
                            <td>@can('sales.view')<a href="{{ route('sales.show', $return->sale) }}">{{ $return->sale?->invoice_no }}</a>@else{{ $return->sale?->invoice_no }}@endcan</td>
                            <td>{{ $return->customer?->name ?? 'Walk-in' }}</td>
                            <td class="text-end">{{ $return->items_count }}</td>
                            <td class="text-end fw-semibold">{{ money((float) $return->refund_amount) }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $return->refund_method)) }}</td>
                            <td><x-status-badge :status="$return->status" /></td>
                            <td class="text-end small text-secondary">{{ $return->return_date?->format('d M Y H:i') }}</td>
                            <td class="text-end"><a href="{{ route('sale-returns.show', $return) }}" class="btn btn-sm btn-light">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><x-empty-state icon="bi-arrow-return-left" title="No sales returns yet" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($returns->hasPages())<div class="card-body border-top">{{ $returns->links() }}</div>@endif
    </div>
@endsection
