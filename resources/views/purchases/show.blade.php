@extends('layouts.app')
@section('title', 'Purchase '.$purchase->reference_no)

@section('content')
    <x-page-header :title="'Purchase '.$purchase->reference_no" :subtitle="$purchase->purchase_date?->format('l, d F Y — H:i')" :breadcrumbs="['Purchases' => route('purchases.index'), 'Details' => '#']">
        <x-slot:actions>
            <a href="{{ route('purchases.pdf', $purchase) }}" class="btn btn-light"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
            @can('purchases.returns')
                <a href="{{ route('purchase-returns.create', ['purchase' => $purchase->id]) }}" class="btn btn-primary"><i class="bi bi-arrow-return-right me-1"></i> Return to Supplier</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-box-seam me-1 text-primary"></i> Received Items</span>
                    <x-status-badge :status="$purchase->status" />
                </div>
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead><tr><th>Product</th><th class="text-end">Qty</th><th class="text-end">Unit Cost</th><th class="text-end">Discount</th><th class="text-end">Tax</th><th class="text-end">Total</th><th class="text-end">Returned</th></tr></thead>
                        <tbody>
                            @foreach ($purchase->items as $item)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $item->product?->name }}</div>
                                        <div class="text-secondary" style="font-size:.72rem;">{{ $item->product?->sku }}</div>
                                    </td>
                                    <td class="text-end">{{ number_format((float) $item->quantity, 2) }} {{ $item->product?->unit?->short_name }}</td>
                                    <td class="text-end">{{ money((float) $item->unit_cost) }}</td>
                                    <td class="text-end">{{ money((float) $item->discount_amount) }}</td>
                                    <td class="text-end">{{ money((float) $item->tax_amount) }}</td>
                                    <td class="text-end fw-semibold">{{ money((float) $item->total) }}</td>
                                    <td class="text-end {{ (float) $item->returned_quantity > 0 ? 'text-warning' : 'text-secondary' }}">{{ number_format((float) $item->returned_quantity, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-body border-top">
                    <div class="row justify-content-end">
                        <div class="col-md-6">
                            <table class="table table-sm mb-0">
                                <tr><td class="text-secondary">Subtotal</td><td class="text-end">{{ money((float) $purchase->subtotal) }}</td></tr>
                                <tr><td class="text-secondary">Discount</td><td class="text-end text-danger">-{{ money((float) $purchase->discount_amount) }}</td></tr>
                                <tr><td class="text-secondary">Tax</td><td class="text-end">{{ money((float) $purchase->tax_amount) }}</td></tr>
                                <tr><td class="text-secondary">Shipping</td><td class="text-end">{{ money((float) $purchase->shipping_amount) }}</td></tr>
                                <tr class="border-top"><td class="fw-bold">Grand Total</td><td class="text-end fw-bold">{{ money((float) $purchase->grand_total) }}</td></tr>
                                <tr><td class="text-secondary">Paid</td><td class="text-end text-success">{{ money((float) $purchase->paid_amount) }}</td></tr>
                                <tr><td class="text-secondary">Due</td><td class="text-end {{ (float) $purchase->due_amount > 0 ? 'text-danger' : '' }}">{{ money((float) $purchase->due_amount) }}</td></tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            @if ($purchase->returns->count())
                <div class="card mb-3">
                    <div class="card-header"><i class="bi bi-arrow-return-right me-1 text-primary"></i> Returns to Supplier</div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead><tr><th>Return No</th><th>Date</th><th class="text-end">Refund</th><th class="text-end"></th></tr></thead>
                            <tbody>
                                @foreach ($purchase->returns as $return)
                                    <tr>
                                        <td class="fw-semibold">{{ $return->return_no }}</td>
                                        <td>{{ $return->return_date?->format('d M Y') }}</td>
                                        <td class="text-end">{{ money((float) $return->refund_amount) }}</td>
                                        <td class="text-end"><a href="{{ route('purchase-returns.show', $return) }}" class="btn btn-sm btn-light">View</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><i class="bi bi-credit-card me-1 text-primary"></i> Payment History</div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            @forelse ($purchase->payments as $payment)
                                <tr>
                                    <td class="small">{{ $payment->paid_at?->format('d M Y H:i') }}</td>
                                    <td>{{ $payment->paymentMethod?->name }}</td>
                                    <td>{{ $payment->reference_no ?? '—' }}</td>
                                    <td class="text-end fw-semibold">{{ money((float) $payment->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-secondary py-3">No payments recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">Supplier</div>
                <div class="card-body">
                    <a href="{{ route('suppliers.show', $purchase->supplier) }}" class="fw-semibold d-block">{{ $purchase->supplier?->name }}</a>
                    <div class="text-secondary small">{{ $purchase->supplier?->company_name }}</div>
                    <div class="text-secondary small">{{ $purchase->supplier?->phone ?? 'No phone' }}</div>
                    <div class="mt-2 small">Outstanding payable: <strong class="{{ (float) $purchase->supplier?->balance > 0 ? 'text-danger' : 'text-success' }}">{{ money((float) $purchase->supplier?->balance) }}</strong></div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">Details</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><td class="text-secondary">Warehouse</td><td class="text-end">{{ $purchase->warehouse?->name }}</td></tr>
                        <tr><td class="text-secondary">Received By</td><td class="text-end">{{ $purchase->user?->name }}</td></tr>
                        <tr><td class="text-secondary">Date</td><td class="text-end">{{ $purchase->purchase_date?->format('d M Y H:i') }}</td></tr>
                    </table>
                    @if ($purchase->note)
                        <hr><p class="small text-secondary mb-0">{{ $purchase->note }}</p>
                    @endif
                </div>
            </div>

            @if ((float) $purchase->due_amount > 0)
                @can('purchases.payments')
                    <div class="card">
                        <div class="card-header"><i class="bi bi-cash-coin me-1 text-primary"></i> Pay Supplier</div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('purchases.payment', $purchase) }}" data-loading>
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Amount</label>
                                    <div class="input-group">
                                        <span class="input-group-text">{{ currency_symbol() }}</span>
                                        <input type="number" step="0.01" min="0.01" max="{{ (float) $purchase->due_amount }}" name="amount" value="{{ (float) $purchase->due_amount }}" class="form-control" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Method</label>
                                    <select name="payment_method_id" class="form-select" required>
                                        @foreach ($paymentMethods as $method)
                                            <option value="{{ $method->id }}">{{ $method->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Reference</label>
                                    <input type="text" name="reference_no" class="form-control" placeholder="Optional">
                                </div>
                                <button class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> Record Payment</button>
                            </form>
                        </div>
                    </div>
                @endcan
            @endif
        </div>
    </div>
@endsection
