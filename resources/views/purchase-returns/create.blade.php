@extends('layouts.app')
@section('title', 'New Purchase Return')

@section('content')
    <x-page-header title="New Purchase Return" subtitle="Return received goods to the supplier" :breadcrumbs="['Purchase Returns' => route('purchase-returns.index'), 'Create' => '#']" />

    @if (! $purchase)
        <div class="card" style="max-width:640px;">
            <div class="card-body">
                <label class="form-label">Select Purchase</label>
                <select class="form-select" onchange="if(this.value){window.location='{{ route('purchase-returns.create') }}?purchase='+this.value;}">
                    <option value="">Choose a received purchase…</option>
                    @foreach ($purchases as $option)
                        <option value="{{ $option->id }}">{{ $option->reference_no }} — {{ $option->supplier?->name }} — {{ money((float) $option->grand_total) }} — {{ $option->purchase_date?->format('d M Y') }}</option>
                    @endforeach
                </select>
                <div class="form-text">Only received purchases can be returned.</div>
            </div>
        </div>
    @else
        <form method="POST" action="{{ route('purchase-returns.store') }}" data-loading>
            @csrf
            <input type="hidden" name="purchase_id" value="{{ $purchase->id }}">

            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-box-seam me-1 text-primary"></i> Purchase {{ $purchase->reference_no }}</span>
                            <a href="{{ route('purchases.show', $purchase) }}" class="small fw-semibold">View purchase</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead><tr><th>Product</th><th class="text-end">Received</th><th class="text-end">Returned</th><th class="text-end">Returnable</th><th class="text-end">Unit Cost</th><th class="text-end" style="width:140px;">Return Qty</th></tr></thead>
                                <tbody>
                                    @foreach ($purchase->items as $index => $item)
                                        @php $returnable = (float) $item->quantity - (float) $item->returned_quantity; @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $item->product?->name }}</div>
                                                <div class="text-secondary" style="font-size:.72rem;">{{ $item->product?->sku }}</div>
                                                <input type="hidden" name="items[{{ $index }}][purchase_item_id]" value="{{ $item->id }}">
                                            </td>
                                            <td class="text-end">{{ number_format((float) $item->quantity, 2) }}</td>
                                            <td class="text-end">{{ number_format((float) $item->returned_quantity, 2) }}</td>
                                            <td class="text-end fw-semibold">{{ number_format($returnable, 2) }}</td>
                                            <td class="text-end">{{ money((float) $item->unit_cost) }}</td>
                                            <td><input type="number" step="0.01" min="0" max="{{ $returnable }}" name="items[{{ $index }}][quantity]" value="0" class="form-control form-control-sm text-end" @disabled($returnable <= 0)></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card mb-3">
                        <div class="card-header">Return Details</div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Return Date</label>
                                <input type="date" name="return_date" value="{{ now()->format('Y-m-d') }}" class="form-control">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Reason</label>
                                <textarea name="reason" rows="3" class="form-control" placeholder="Damaged, expired, wrong delivery…"></textarea>
                            </div>
                            <div class="alert alert-info small mb-0">
                                <i class="bi bi-info-circle me-1"></i>
                                Outstanding payable is reduced first; any excess is recorded as a cash refund from the supplier.
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-body d-grid gap-2">
                            <button class="btn btn-primary btn-lg"><i class="bi bi-check2 me-1"></i> Process Return</button>
                            <a href="{{ route('purchase-returns.index') }}" class="btn btn-light">Cancel</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    @endif
@endsection
