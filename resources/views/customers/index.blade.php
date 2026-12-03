@extends('layouts.app')
@section('title', 'Customers')

@section('content')
    <x-page-header title="Customers" subtitle="Customer accounts, purchase history and receivables">
        <x-slot:actions>
            @can('customers.create')
                <a href="{{ route('customers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Customer</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Total Customers" :value="number_format($totals['count'])" icon="bi-people" tone="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Total Receivable" :value="money((float) $totals['receivable'])" icon="bi-arrow-down-circle" tone="warning" /></div>
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Name, phone or email">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select"><option value="">All</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Due</label>
                    <select name="due" class="form-select"><option value="">All</option><option value="yes" @selected(request('due') === 'yes')>Has due</option><option value="no" @selected(request('due') === 'no')>No due</option></select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('customers.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Customer</th><th>Type</th><th>Purchases</th><th class="text-end">Balance</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td>
                                <a href="{{ route('customers.show', $customer) }}" class="fw-semibold d-block">{{ $customer->name }}</a>
                                <span class="text-secondary" style="font-size:.72rem;">{{ $customer->phone ?? 'No phone' }} @if($customer->email) · {{ $customer->email }} @endif</span>
                            </td>
                            <td><span class="badge badge-soft-secondary">{{ ucfirst($customer->customer_type) }}</span></td>
                            <td>{{ $customer->sales_count }}</td>
                            <td class="text-end fw-semibold {{ (float) $customer->balance > 0 ? 'text-danger' : 'text-success' }}">{{ money((float) $customer->balance) }}</td>
                            <td><x-status-badge :status="$customer->status" /></td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('customers.show', $customer) }}" class="btn btn-light" title="View"><i class="bi bi-eye"></i></a>
                                    @can('customers.edit')
                                        <a href="{{ route('customers.edit', $customer) }}" class="btn btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                    @can('customers.delete')
                                        <form method="POST" action="{{ route('customers.destroy', $customer) }}" data-confirm="Delete {{ $customer->name }}?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-light text-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty-state icon="bi-people" title="No customers yet" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($customers->hasPages())<div class="card-body border-top">{{ $customers->links() }}</div>@endif
    </div>
@endsection
