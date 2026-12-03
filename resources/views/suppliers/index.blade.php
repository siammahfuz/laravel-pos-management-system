@extends('layouts.app')
@section('title', 'Suppliers')

@section('content')
    <x-page-header title="Suppliers" subtitle="Supplier accounts, purchase history and payables">
        <x-slot:actions>
            @can('suppliers.create')
                <a href="{{ route('suppliers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Supplier</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Total Suppliers" :value="number_format($totals['count'])" icon="bi-truck" tone="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card label="Total Payable" :value="money((float) $totals['payable'])" icon="bi-arrow-up-circle" tone="warning" /></div>
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Name, company, phone or email">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select"><option value="">All</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Payable</label>
                    <select name="due" class="form-select"><option value="">All</option><option value="yes" @selected(request('due') === 'yes')>Has payable</option><option value="no" @selected(request('due') === 'no')>No payable</option></select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('suppliers.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Supplier</th><th>Company</th><th>Purchases</th><th class="text-end">Payable</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td>
                                <a href="{{ route('suppliers.show', $supplier) }}" class="fw-semibold d-block">{{ $supplier->name }}</a>
                                <span class="text-secondary" style="font-size:.72rem;">{{ $supplier->phone ?? 'No phone' }} @if($supplier->email) · {{ $supplier->email }} @endif</span>
                            </td>
                            <td>{{ $supplier->company_name ?? '—' }}</td>
                            <td>{{ $supplier->purchases_count }}</td>
                            <td class="text-end fw-semibold {{ (float) $supplier->balance > 0 ? 'text-danger' : 'text-success' }}">{{ money((float) $supplier->balance) }}</td>
                            <td><x-status-badge :status="$supplier->status" /></td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('suppliers.show', $supplier) }}" class="btn btn-light" title="View"><i class="bi bi-eye"></i></a>
                                    @can('suppliers.edit')
                                        <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                    @can('suppliers.delete')
                                        <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" data-confirm="Delete {{ $supplier->name }}?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-light text-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty-state icon="bi-truck" title="No suppliers yet" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($suppliers->hasPages())<div class="card-body border-top">{{ $suppliers->links() }}</div>@endif
    </div>
@endsection
