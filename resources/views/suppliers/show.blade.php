@extends('layouts.app')
@section('title', $supplier->name)

@section('content')
    <x-page-header :title="$supplier->name" :subtitle="$supplier->company_name ?? 'Supplier account'" :breadcrumbs="['Suppliers' => route('suppliers.index'), 'Details' => '#']">
        <x-slot:actions>
            <a href="{{ route('suppliers.ledger', $supplier) }}" class="btn btn-light"><i class="bi bi-download me-1"></i> Ledger CSV</a>
            @can('suppliers.edit')
                <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> Edit</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Total Purchases" :value="money((float) $summary['purchases'])" icon="bi-box-seam" tone="primary" :meta="$summary['count'].' orders'" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Total Paid" :value="money((float) $summary['paid'])" icon="bi-cash" tone="success" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Outstanding Payable" :value="money((float) $supplier->balance)" icon="bi-exclamation-circle" tone="warning" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Status" :value="ucfirst($supplier->status)" icon="bi-truck" :tone="$supplier->status === 'active' ? 'success' : 'danger'" /></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">Contact Information</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><td class="text-secondary">Company</td><td class="text-end">{{ $supplier->company_name ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Phone</td><td class="text-end">{{ $supplier->phone ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Email</td><td class="text-end">{{ $supplier->email ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Address</td><td class="text-end">{{ $supplier->address ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Since</td><td class="text-end">{{ $supplier->created_at?->format('d M Y') }}</td></tr>
                    </table>
                    @if ($supplier->notes)
                        <hr>
                        <p class="small text-secondary mb-0">{{ $supplier->notes }}</p>
                    @endif
                </div>
            </div>

            @can('suppliers.payments')
                <div class="card">
                    <div class="card-header"><i class="bi bi-cash-coin me-1 text-primary"></i> Pay Supplier</div>
                    <div class="card-body">
                        @if ((float) $supplier->balance > 0)
                            <form method="POST" action="{{ route('suppliers.payment', $supplier) }}" data-loading>
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Amount</label>
                                    <div class="input-group">
                                        <span class="input-group-text">{{ currency_symbol() }}</span>
                                        <input type="number" step="0.01" min="0.01" max="{{ (float) $supplier->balance }}" name="amount" class="form-control" value="{{ (float) $supplier->balance }}" required>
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
                            <p class="text-secondary small mb-0">This supplier has no outstanding payable.</p>
                        @endif
                    </div>
                </div>
            @endcan
        </div>

        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-box-seam me-1 text-primary"></i> Recent Purchases</span>
                    @can('purchases.view')
                        <a href="{{ route('purchases.index', ['supplier' => $supplier->id]) }}" class="small fw-semibold">View all</a>
                    @endcan
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Reference</th><th>Warehouse</th><th class="text-end">Total</th><th class="text-end">Due</th><th>Status</th><th class="text-end">Date</th></tr></thead>
                        <tbody>
                            @forelse ($purchases as $purchase)
                                <tr>
                                    <td>@can('purchases.view')<a href="{{ route('purchases.show', $purchase) }}" class="fw-semibold">{{ $purchase->reference_no }}</a>@else{{ $purchase->reference_no }}@endcan</td>
                                    <td>{{ $purchase->warehouse?->name }}</td>
                                    <td class="text-end fw-semibold">{{ money((float) $purchase->grand_total) }}</td>
                                    <td class="text-end {{ (float) $purchase->due_amount > 0 ? 'text-danger' : '' }}">{{ money((float) $purchase->due_amount) }}</td>
                                    <td><x-status-badge :status="$purchase->payment_status" /></td>
                                    <td class="text-end small text-secondary">{{ $purchase->purchase_date?->format('d M Y') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-secondary py-3">No purchases yet.</td></tr>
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
