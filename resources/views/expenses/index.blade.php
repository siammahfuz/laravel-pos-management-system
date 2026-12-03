@extends('layouts.app')
@section('title', 'Expenses')

@section('content')
    <x-page-header title="Expenses" subtitle="Operating costs, bills and petty cash">
        <x-slot:actions>
            <a href="{{ route('expenses.export', request()->query()) }}" class="btn btn-light"><i class="bi bi-download me-1"></i> Export</a>
            @can('expenses.create')
                <a href="{{ route('expenses.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Expense</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-3">
        <div class="col-sm-6"><x-stat-card label="Expenses on This Page" :value="money((float) $total)" icon="bi-wallet2" tone="danger" /></div>
        <div class="col-sm-6"><x-stat-card label="Matching Records" :value="number_format($expenses->total())" icon="bi-list-check" tone="primary" /></div>
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Reference or note">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Method</label>
                    <select name="payment_method" class="form-select">
                        <option value="">All</option>
                        @foreach ($paymentMethods as $method)
                            <option value="{{ $method->id }}" @selected((int) request('payment_method') === $method->id)>{{ $method->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
                <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('expenses.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise me-1"></i> Reset</a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Reference</th><th>Category</th><th>Method</th><th>Warehouse</th><th>Recorded By</th><th class="text-end">Amount</th><th class="text-end">Date</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($expenses as $expense)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $expense->reference_no }}</div>
                                <div class="text-secondary" style="font-size:.72rem;">{{ \Illuminate\Support\Str::limit($expense->note, 40) ?: 'No note' }}</div>
                            </td>
                            <td>{{ $expense->category?->name }}</td>
                            <td>{{ $expense->paymentMethod?->name ?? '—' }}</td>
                            <td>{{ $expense->warehouse?->name ?? '—' }}</td>
                            <td class="small">{{ $expense->user?->name }}</td>
                            <td class="text-end fw-semibold text-danger">{{ money((float) $expense->amount) }}</td>
                            <td class="text-end small text-secondary">{{ $expense->expense_date?->format('d M Y') }}</td>
                            <td>
                                <div class="table-actions">
                                    @if ($expense->attachment)
                                        <a href="{{ asset('storage/'.$expense->attachment) }}" target="_blank" class="btn btn-light" title="Attachment"><i class="bi bi-paperclip"></i></a>
                                    @endif
                                    @can('expenses.create')
                                        <a href="{{ route('expenses.edit', $expense) }}" class="btn btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                    @can('expenses.delete')
                                        <form method="POST" action="{{ route('expenses.destroy', $expense) }}" data-confirm="Delete expense {{ $expense->reference_no }}?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-light text-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-empty-state icon="bi-wallet2" title="No expenses found" message="Record rent, utilities, salaries and other costs here." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($expenses->hasPages())<div class="card-body border-top">{{ $expenses->links() }}</div>@endif
    </div>
@endsection
