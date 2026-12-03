@extends('layouts.app')
@section('title', 'New Sales Return')

@section('content')
    <x-page-header title="New Sales Return" subtitle="Select an invoice and the quantities being returned" :breadcrumbs="['Sales Returns' => route('sale-returns.index'), 'Create' => '#']" />

    @if (! $sale)
        <div class="card" style="max-width:640px;">
            <div class="card-body">
                <label class="form-label">Select Invoice</label>
                <select class="form-select" onchange="if(this.value){window.location='{{ route('sale-returns.create') }}?sale='+this.value;}">
                    <option value="">Choose a completed sale…</option>
                    @foreach ($sales as $option)
                        <option value="{{ $option->id }}">{{ $option->invoice_no }} — {{ $option->customer?->name ?? 'Walk-in' }} — {{ money((float) $option->grand_total) }} — {{ $option->sale_date?->format('d M Y') }}</option>
                    @endforeach
                </select>
                <div class="form-text">Only completed sales can be returned. You may search by scrolling the list.</div>
            </div>
        </div>
    @else
        <form method="POST" action="{{ route('sale-returns.store') }}" data-loading>
            @csrf
            <input type="hidden" name="sale_id" value="{{ $sale->id }}">

            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-receipt me-1 text-primary"></i> Invoice {{ $sale->invoice_no }}</span>
                            <a href="{{ route('sales.show', $sale) }}" class="small fw-semibold">View invoice</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead><tr><th>Product</th><th class="text-end">Sold</th><th class="text-end">Returned</th><th class="text-end">Returnable</th><th class="text-end">Unit Price</th><th class="text-end" style="width:140px;">Return Qty</th></tr></thead>
                                <tbody>
                                    @foreach ($sale->items as $index => $item)
                                        @php $returnable = (float) $item->quantity - (float) $item->returned_quantity; @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $item->product?->name }}</div>
                                                <div class="text-secondary" style="font-size:.72rem;">{{ $item->product?->sku }}</div>
                                                <input type="hidden" name="items[{{ $index }}][sale_item_id]" value="{{ $item->id }}">
                                            </td>
                                            <td class="text-end">{{ number_format((float) $item->quantity, 2) }}</td>
                                            <td class="text-end">{{ number_format((float) $item->returned_quantity, 2) }}</td>
                                            <td class="text-end fw-semibold">{{ number_format($returnable, 2) }}</td>
                                            <td class="text-end">{{ money((float) $item->unit_price) }}</td>
                                            <td>
                                                <input type="number" step="0.01" min="0" max="{{ $returnable }}" name="items[{{ $index }}][quantity]" value="0" class="form-control form-control-sm text-end" @disabled($returnable <= 0)>
                                            </td>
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
                                <label class="form-label">Refund Method <span class="text-danger">*</span></label>
                                <select name="refund_method" class="form-select" required>
                                    <option value="cash">Cash</option>
                                    <option value="card">Card</option>
                                    <option value="mobile_banking">Mobile Banking</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="credit">Store Credit / Offset Due</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Reason</label>
                                <textarea name="reason" rows="3" class="form-control" placeholder="Damaged, wrong item, customer request…"></textarea>
                            </div>
                            <div class="alert alert-info small mb-3">
                                <i class="bi bi-info-circle me-1"></i>
                                If this invoice has outstanding credit, the refund offsets the due first and only the remainder is paid out.
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-body d-grid gap-2">
                            <button class="btn btn-primary btn-lg"><i class="bi bi-check2 me-1"></i> Process Return</button>
                            <a href="{{ route('sale-returns.index') }}" class="btn btn-light">Cancel</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    @endif
@endsection
