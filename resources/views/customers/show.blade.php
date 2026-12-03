@extends('layouts.app')
@section('title', $customer->name)

@section('content')
    <x-page-header :title="$customer->name" :subtitle="$customer->phone ?? 'Customer account'" :breadcrumbs="['Customers' => route('customers.index'), 'Details' => '#']">
        <x-slot:actions>
            <a href="{{ route('customers.ledger', $customer) }}" class="btn btn-light"><i class="bi bi-download me-1"></i> Ledger CSV</a>
            @can('customers.edit')
                <a href="{{ route('customers.edit', $customer) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> Edit</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Total Purchases" :value="money((float) $summary['sales'])" icon="bi-bag-check" tone="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Total Paid" :value="money((float) $summary['paid'])" icon="bi-cash" tone="success" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Outstanding Due" :value="money((float) $customer->balance)" icon="bi-exclamation-circle" tone="warning" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Status" :value="ucfirst($customer->status)" icon="bi-person-check" :tone="$customer->status === 'active' ? 'success' : 'danger'" :meta="ucfirst($customer->customer_type).' customer'" /></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">Contact Information</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><td class="text-secondary">Phone</td><td class="text-end">{{ $customer->phone ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Email</td><td class="text-end">{{ $customer->email ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Type</td><td class="text-end">{{ ucfirst($customer->customer_type) }}</td></tr>
                        <tr><td class="text-secondary">Address</td><td class="text-end">{{ $customer->address ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Since</td><td class="text-end">{{ $customer->created_at?->format('d M Y') }}</td></tr>
                    </table>
                    @if ($customer->notes)
                        <hr>
                        <p class="small text-secondary mb-0">{{ $customer->notes }}</p>
                    @endif
                </div>
            </div>

            @can('customers.payments')
                <div class="card">
                    <div class="card-header"><i class="bi bi-cash-coin me-1 text-primary"></i> Receive Payment</div>
                    <div class="card-body">
                        @if ((float) $customer->balance > 0)
                            <form method="POST" action="{{ route('customers.payment', $customer) }}" data-loading>
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Amount</label>
                                    <div class="input-group">
                                        <span class="input-group-text">{{ currency_symbol() }}</span>
                                        <input type="number" step="0.01" min="0.01" max="{{ (float) $customer->balance }}" name="amount" class="form-control" value="{{ (float) $customer->balance }}" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Payment Method</label>
                                    <select name="payment_method_id" class="form-select" required>
                                        @foreach ($paymentMethods as $method)
                                            <option value="{{ $method->id }}">{{ $method->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Note</label>
                                    <input type="text" name="note" class="form-control" placeholder="Optional reference">
                                </div>
                                <button class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> Record Payment</button>
                            </form>
                        @else
                            <p class="text-secondary small mb-0">This account has no outstanding balance.</p>
                        @endif
                    </div>
                </div>
            @endcan
        </div>

        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-receipt me-1 text-primary"></i> Recent Sales</span>
                    @can('sales.view')
                        <a href="{{ route('sales.index', ['customer' => $customer->id]) }}" class="small fw-semibold">View all</a>
                    @endcan
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Invoice</th><th>Warehouse</th><th class="text-end">Total</th><th class="text-end">Due</th><th>Status</th><th class="text-end">Date</th></tr></thead>
                        <tbody>
                            @forelse ($sales as $sale)
                                <tr>
                                    <td>@can('sales.view')<a href="{{ route('sales.show', $sale) }}" class="fw-semibold">{{ $sale->invoice_no }}</a>@else{{ $sale->invoice_no }}@endcan</td>
                                    <td>{{ $sale->warehouse?->name }}</td>
                                    <td class="text-end fw-semibold">{{ money((float) $sale->grand_total) }}</td>
                                    <td class="text-end {{ (float) $sale->due_amount > 0 ? 'text-danger' : '' }}">{{ money((float) $sale->due_amount) }}</td>
                                    <td><x-status-badge :status="$sale->payment_status" /></td>
                                    <td class="text-end small text-secondary">{{ $sale->sale_date?->format('d M Y') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-secondary py-3">No sales yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-journal-text me-1 text-primary"></i> Account Ledger</div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Date</th><th>Type</th><th>Description</th><th class="text-end">Amount</th><th class="text-end">Balance</th></tr></thead>
                        <tbody>
                            @forelse ($transactions as $tx)
                                <tr>
                                    <td class="small">{{ $tx->transacted_at?->format('d M Y H:i') }}</td>
                                    <td><span class="badge badge-soft-secondary">{{ ucfirst(str_replace('_', ' ', $tx->type)) }}</span></td>
                                    <td class="small">{{ $tx->description }}</td>
                                    <td class="text-end">{{ money((float) $tx->amount) }}</td>
                                    <td class="text-end fw-semibold">{{ money((float) $tx->balance_after) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-secondary py-3">No ledger entries yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($transactions->hasPages())<div class="card-body border-top">{{ $transactions->links() }}</div>@endif
            </div>
        </div>
    </div>
@endsection
