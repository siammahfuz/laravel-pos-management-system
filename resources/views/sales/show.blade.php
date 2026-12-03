@extends('layouts.app')
@section('title', 'Sale '.$sale->invoice_no)

@section('content')
    <x-page-header :title="'Invoice '.$sale->invoice_no" :subtitle="$sale->sale_date?->format('l, d F Y — H:i')" :breadcrumbs="['Sales' => route('sales.index'), 'Details' => '#']">
        <x-slot:actions>
            <a href="{{ route('sales.invoice', $sale) }}" target="_blank" class="btn btn-light"><i class="bi bi-file-earmark-text me-1"></i> Invoice</a>
            <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="btn btn-light"><i class="bi bi-receipt me-1"></i> Receipt</a>
            <a href="{{ route('sales.pdf', $sale) }}" class="btn btn-light"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</a>
            @if ($sale->status === 'completed')
                @can('sales.returns')
                    <a href="{{ route('sale-returns.create', ['sale' => $sale->id]) }}" class="btn btn-primary"><i class="bi bi-arrow-return-left me-1"></i> Return</a>
                @endcan
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-basket3 me-1 text-primary"></i> Sold Items</span>
                    <x-status-badge :status="$sale->status" />
                </div>
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead><tr><th>Product</th><th class="text-end">Qty</th><th class="text-end">Price</th><th class="text-end">Discount</th><th class="text-end">Tax</th><th class="text-end">Total</th><th class="text-end">Returned</th></tr></thead>
                        <tbody>
                            @foreach ($sale->items as $item)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $item->product?->name }}</div>
                                        <div class="text-secondary" style="font-size:.72rem;">{{ $item->product?->sku }}</div>
                                    </td>
                                    <td class="text-end">{{ number_format((float) $item->quantity, 2) }} {{ $item->product?->unit?->short_name }}</td>
                                    <td class="text-end">{{ money((float) $item->unit_price) }}</td>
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
                                <tr><td class="text-secondary">Subtotal</td><td class="text-end">{{ money((float) $sale->subtotal) }}</td></tr>
                                <tr><td class="text-secondary">Discount</td><td class="text-end text-danger">-{{ money((float) $sale->discount_amount) }}</td></tr>
                                <tr><td class="text-secondary">Tax</td><td class="text-end">{{ money((float) $sale->tax_amount) }}</td></tr>
                                <tr><td class="text-secondary">Shipping</td><td class="text-end">{{ money((float) $sale->shipping_amount) }}</td></tr>
                                <tr class="border-top"><td class="fw-bold">Grand Total</td><td class="text-end fw-bold">{{ money((float) $sale->grand_total) }}</td></tr>
                                <tr><td class="text-secondary">Paid</td><td class="text-end text-success">{{ money((float) $sale->paid_amount) }}</td></tr>
                                <tr><td class="text-secondary">Due</td><td class="text-end {{ (float) $sale->due_amount > 0 ? 'text-danger' : '' }}">{{ money((float) $sale->due_amount) }}</td></tr>
                                @if ((float) $sale->change_amount > 0)
                                    <tr><td class="text-secondary">Change Given</td><td class="text-end">{{ money((float) $sale->change_amount) }}</td></tr>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            @if ($sale->returns->count())
                <div class="card mb-3">
                    <div class="card-header"><i class="bi bi-arrow-return-left me-1 text-primary"></i> Returns Against This Sale</div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead><tr><th>Return No</th><th>Date</th><th class="text-end">Refund</th><th>Method</th><th class="text-end"></th></tr></thead>
                            <tbody>
                                @foreach ($sale->returns as $return)
                                    <tr>
                                        <td class="fw-semibold">{{ $return->return_no }}</td>
                                        <td>{{ $return->return_date?->format('d M Y') }}</td>
                                        <td class="text-end">{{ money((float) $return->refund_amount) }}</td>
                                        <td>{{ ucfirst(str_replace('_', ' ', $return->refund_method)) }}</td>
                                        <td class="text-end"><a href="{{ route('sale-returns.show', $return) }}" class="btn btn-sm btn-light">View</a></td>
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
                        <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th>Received By</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            @forelse ($sale->payments as $payment)
                                <tr>
                                    <td class="small">{{ $payment->paid_at?->format('d M Y H:i') }}</td>
                                    <td>{{ $payment->paymentMethod?->name }}</td>
                                    <td>{{ $payment->reference_no ?? '—' }}</td>
                                    <td>{{ $payment->user?->name ?? '—' }}</td>
                                    <td class="text-end fw-semibold">{{ money((float) $payment->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-secondary py-3">No payments recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">Customer</div>
                <div class="card-body">
                    @if ($sale->customer)
                        <a href="{{ route('customers.show', $sale->customer) }}" class="fw-semibold d-block">{{ $sale->customer->name }}</a>
                        <div class="text-secondary small">{{ $sale->customer->phone ?? 'No phone' }}</div>
                        <div class="text-secondary small">{{ $sale->customer->email ?? '' }}</div>
                        <div class="mt-2 small">Outstanding balance: <strong class="{{ (float) $sale->customer->balance > 0 ? 'text-danger' : 'text-success' }}">{{ money((float) $sale->customer->balance) }}</strong></div>
                    @else
                        <p class="mb-0 text-secondary">Walk-in customer</p>
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">Details</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><td class="text-secondary">Warehouse</td><td class="text-end">{{ $sale->warehouse?->name }}</td></tr>
                        <tr><td class="text-secondary">Cashier</td><td class="text-end">{{ $sale->user?->name }}</td></tr>
                        <tr><td class="text-secondary">Date</td><td class="text-end">{{ $sale->sale_date?->format('d M Y H:i') }}</td></tr>
                        <tr><td class="text-secondary">Cost</td><td class="text-end">{{ money((float) $sale->cost_total) }}</td></tr>
                        <tr><td class="text-secondary">Profit</td><td class="text-end text-success">{{ money((float) $sale->profit) }}</td></tr>
                    </table>
                    @if ($sale->note)
                        <hr><p class="small text-secondary mb-0">{{ $sale->note }}</p>
                    @endif
                </div>
            </div>

            @if ($sale->status === 'completed' && (float) $sale->due_amount > 0)
                @can('sales.payments')
                    <div class="card mb-3">
                        <div class="card-header"><i class="bi bi-cash-coin me-1 text-primary"></i> Record Payment</div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('sales.payment', $sale) }}" data-loading>
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Amount</label>
                                    <div class="input-group">
                                        <span class="input-group-text">{{ currency_symbol() }}</span>
                                        <input type="number" step="0.01" min="0.01" max="{{ (float) $sale->due_amount }}" name="amount" value="{{ (float) $sale->due_amount }}" class="form-control" required>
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

            @if ($sale->status === 'completed')
                @can('sales.cancel')
                    <div class="card border-danger-subtle">
                        <div class="card-header text-danger">Cancel Sale</div>
                        <div class="card-body">
                            <p class="small text-secondary">Cancelling restores stock and reverses customer balances. The invoice is preserved for audit.</p>
                            <form method="POST" action="{{ route('sales.cancel', $sale) }}" data-confirm="Cancel this sale and restore stock?">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Reason <span class="text-danger">*</span></label>
                                    <input type="text" name="reason" class="form-control" required>
                                </div>
                                <button class="btn btn-outline-danger w-100"><i class="bi bi-x-circle me-1"></i> Cancel Sale</button>
                            </form>
                        </div>
                    </div>
                @endcan
            @endif
        </div>
    </div>
@endsection
