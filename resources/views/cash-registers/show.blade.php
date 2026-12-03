@extends('layouts.app')
@section('title', 'Cash Register Session')

@section('content')
    <x-page-header :title="'Cash Register #'.$register->id" :subtitle="$register->opened_at?->format('l, d F Y — H:i')" :breadcrumbs="['Cash Register' => route('cash-registers.index'), 'Session' => '#']">
        <x-slot:actions>
            <x-status-badge :status="$register->status" />
            <a href="{{ route('cash-registers.index') }}" class="btn btn-light">Back</a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Opening Float" :value="money((float) $register->opening_balance)" icon="bi-wallet2" tone="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Expected Balance" :value="money((float) $register->expected_balance)" icon="bi-calculator" tone="info" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Counted Balance" :value="money((float) $register->closing_balance)" icon="bi-cash-stack" tone="success" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Difference" :value="money((float) $register->difference)" icon="bi-arrow-left-right" :tone="(float) $register->difference < 0 ? 'danger' : 'success'" /></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-list-check me-1 text-primary"></i> Cash Movements</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Date</th><th>Type</th><th>Description</th><th>By</th><th class="text-end">In</th><th class="text-end">Out</th></tr></thead>
                        <tbody>
                            @forelse ($register->transactions as $transaction)
                                <tr>
                                    <td class="small text-secondary">{{ $transaction->transacted_at?->format('d M H:i') }}</td>
                                    <td><span class="badge badge-soft-secondary">{{ ucfirst(str_replace('_', ' ', $transaction->type)) }}</span></td>
                                    <td class="small">
                                        {{ $transaction->description }}
                                        @if ($transaction->paymentMethod)
                                            <span class="text-secondary">· {{ $transaction->paymentMethod->name }}</span>
                                        @endif
                                    </td>
                                    <td class="small">{{ $transaction->user?->name }}</td>
                                    <td class="text-end text-success">{{ $transaction->direction === 'in' ? money((float) $transaction->amount) : '—' }}</td>
                                    <td class="text-end text-danger">{{ $transaction->direction === 'out' ? money((float) $transaction->amount) : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-secondary py-4">No cash movements recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-calculator me-1 text-primary"></i> Session Summary</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <table class="table table-sm mb-0">
                                <tr><td class="text-secondary">Opening Float</td><td class="text-end">{{ money((float) $register->opening_balance) }}</td></tr>
                                <tr><td class="text-secondary">Cash Sales</td><td class="text-end text-success">{{ money((float) $register->total_cash_sales) }}</td></tr>
                                <tr><td class="text-secondary">Customer Collections</td><td class="text-end text-success">{{ money((float) $register->total_collections) }}</td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm mb-0">
                                <tr><td class="text-secondary">Expenses</td><td class="text-end text-danger">{{ money((float) $register->total_expenses) }}</td></tr>
                                <tr><td class="text-secondary">Supplier Payments</td><td class="text-end text-danger">{{ money((float) $register->total_supplier_payments) }}</td></tr>
                                <tr><td class="text-secondary">Expected Balance</td><td class="text-end fw-bold">{{ money((float) $register->expected_balance) }}</td></tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">Session Details</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><td class="text-secondary">Cashier</td><td class="text-end">{{ $register->user?->name }}</td></tr>
                        <tr><td class="text-secondary">Warehouse</td><td class="text-end">{{ $register->warehouse?->name }}</td></tr>
                        <tr><td class="text-secondary">Opened</td><td class="text-end">{{ $register->opened_at?->format('d M Y H:i') }}</td></tr>
                        <tr><td class="text-secondary">Closed</td><td class="text-end">{{ $register->closed_at?->format('d M Y H:i') ?? '—' }}</td></tr>
                    </table>
                    @if ($register->note)
                        <hr><p class="small text-secondary mb-0">{{ $register->note }}</p>
                    @endif
                </div>
            </div>

            @if ($register->status === 'open')
                @can('cash-register.manage')
                    <div class="card mb-3">
                        <div class="card-header"><i class="bi bi-plus-slash-minus me-1 text-primary"></i> Manual Cash Movement</div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('cash-registers.movement', $register) }}" data-loading>
                                @csrf
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label small">Direction</label>
                                        <select name="direction" class="form-select form-select-sm">
                                            <option value="in">Cash In</option>
                                            <option value="out">Cash Out</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small">Amount</label>
                                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small">Description</label>
                                        <input type="text" name="description" class="form-control form-control-sm" placeholder="Petty cash, float top-up…" required>
                                    </div>
                                    <div class="col-12">
                                        <button class="btn btn-primary btn-sm w-100"><i class="bi bi-check2 me-1"></i> Record Movement</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card border-danger-subtle">
                        <div class="card-header text-danger"><i class="bi bi-lock me-1"></i> Close Register</div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('cash-registers.close', $register) }}" data-loading>
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Counted Closing Balance <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text">{{ currency_symbol() }}</span>
                                        <input type="number" step="0.01" min="0" name="closing_balance" class="form-control" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Closing Note</label>
                                    <input type="text" name="note" class="form-control" placeholder="Optional">
                                </div>
                                <button class="btn btn-outline-danger w-100" data-confirm="Close this cash register? This cannot be undone."><i class="bi bi-lock me-1"></i> Close Register</button>
                            </form>
                        </div>
                    </div>
                @endcan
            @endif
        </div>
    </div>
@endsection
