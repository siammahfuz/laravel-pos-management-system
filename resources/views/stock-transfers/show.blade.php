@extends('layouts.app')
@section('title', 'Transfer '.$transfer->reference_no)

@section('content')
    <x-page-header :title="'Transfer '.$transfer->reference_no" :subtitle="$transfer->transferred_at?->format('l, d F Y — H:i')" :breadcrumbs="['Stock Transfers' => route('stock-transfers.index'), 'Details' => '#']">
        <x-slot:actions>
            <a href="{{ route('stock-transfers.index') }}" class="btn btn-light">Back</a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-arrow-left-right me-1 text-primary"></i> Transferred Items</span>
                    <x-status-badge :status="$transfer->status" />
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Product</th><th class="text-end">Quantity</th><th class="text-end">Unit Cost</th><th class="text-end">Total Cost</th></tr></thead>
                        <tbody>
                            @foreach ($transfer->items as $item)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $item->product?->name }}</div>
                                        <div class="text-secondary" style="font-size:.72rem;">{{ $item->product?->sku }}</div>
                                    </td>
                                    <td class="text-end">{{ number_format((float) $item->quantity, 2) }}</td>
                                    <td class="text-end">{{ money((float) $item->unit_cost) }}</td>
                                    <td class="text-end fw-semibold">{{ money((float) $item->quantity * (float) $item->unit_cost) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-top">
                                <td colspan="3" class="text-end fw-bold">Total Cost Value</td>
                                <td class="text-end fw-bold">{{ money((float) $transfer->items->sum(fn ($item) => (float) $item->quantity * (float) $item->unit_cost)) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">Route</div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="soft-primary rounded-2 px-3 py-2 fw-semibold">{{ $transfer->fromWarehouse?->name }}</span>
                        <i class="bi bi-arrow-right text-secondary"></i>
                        <span class="soft-success rounded-2 px-3 py-2 fw-semibold">{{ $transfer->toWarehouse?->name }}</span>
                    </div>
                    <table class="table table-sm mb-0">
                        <tr><td class="text-secondary">Created By</td><td class="text-end">{{ $transfer->user?->name }}</td></tr>
                        <tr><td class="text-secondary">Approved By</td><td class="text-end">{{ $transfer->approver?->name ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Date</td><td class="text-end">{{ $transfer->transferred_at?->format('d M Y H:i') }}</td></tr>
                    </table>
                    @if ($transfer->note)
                        <hr><p class="small text-secondary mb-0">{{ $transfer->note }}</p>
                    @endif
                </div>
            </div>

            @if ($transfer->status === 'pending')
                @can('inventory.transfer')
                    <div class="card border-danger-subtle">
                        <div class="card-header text-danger">Cancel Transfer</div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('stock-transfers.destroy', $transfer) }}" data-confirm="Delete this pending transfer?">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger w-100"><i class="bi bi-trash me-1"></i> Delete Transfer</button>
                            </form>
                        </div>
                    </div>
                @endcan
            @endif
        </div>
    </div>
@endsection
