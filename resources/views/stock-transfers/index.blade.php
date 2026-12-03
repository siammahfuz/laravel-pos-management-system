@extends('layouts.app')
@section('title', 'Stock Transfers')

@section('content')
    <x-page-header title="Stock Transfers" subtitle="Move stock between warehouses with a full audit trail">
        <x-slot:actions>
            @can('inventory.transfer')
                <a href="{{ route('stock-transfers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> New Transfer</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Transfer reference">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                        <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('stock-transfers.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>From</th>
                        <th>To</th>
                        <th class="text-end">Items</th>
                        <th>By</th>
                        <th>Status</th>
                        <th class="text-end">Date</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transfers as $transfer)
                        <tr>
                            <td><a href="{{ route('stock-transfers.show', $transfer) }}" class="fw-semibold">{{ $transfer->reference_no }}</a></td>
                            <td>{{ $transfer->fromWarehouse?->name }}</td>
                            <td>{{ $transfer->toWarehouse?->name }}</td>
                            <td class="text-end">{{ $transfer->items_count }}</td>
                            <td class="small">{{ $transfer->user?->name }}</td>
                            <td><x-status-badge :status="$transfer->status" /></td>
                            <td class="text-end small text-secondary">{{ $transfer->transferred_at?->format('d M Y H:i') }}</td>
                            <td class="text-end"><a href="{{ route('stock-transfers.show', $transfer) }}" class="btn btn-sm btn-light">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-empty-state icon="bi-arrow-left-right" title="No stock transfers yet" message="Transfer stock between warehouses to balance inventory." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transfers->hasPages())<div class="card-body border-top">{{ $transfers->links() }}</div>@endif
    </div>
@endsection
