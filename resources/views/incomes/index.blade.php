@extends('layouts.app')
@section('title', 'Other Income')

@section('content')
    <x-page-header title="Other Income" subtitle="Non-sales revenue such as service charges and misc income">
        <x-slot:actions>
            <a href="{{ route('incomes.export', request()->query()) }}" class="btn btn-light"><i class="bi bi-download me-1"></i> Export</a>
            @can('incomes.create')
                <a href="{{ route('incomes.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Income</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-3">
        <div class="col-sm-6"><x-stat-card label="Income on This Page" :value="money((float) $total)" icon="bi-cash-stack" tone="success" /></div>
        <div class="col-sm-6"><x-stat-card label="Matching Records" :value="number_format($incomes->total())" icon="bi-list-check" tone="primary" /></div>
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Reference or source">
                </div>
                <div class="col-md-3"><label class="form-label">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('incomes.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Reference</th><th>Source</th><th>Method</th><th>Warehouse</th><th>Recorded By</th><th class="text-end">Amount</th><th class="text-end">Date</th><th class="text-end"></th></tr></thead>
                <tbody>
                    @forelse ($incomes as $income)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $income->reference_no }}</div>
                                <div class="text-secondary" style="font-size:.72rem;">{{ \Illuminate\Support\Str::limit($income->note, 40) }}</div>
                            </td>
                            <td>{{ $income->source }}</td>
                            <td>{{ $income->paymentMethod?->name ?? '—' }}</td>
                            <td>{{ $income->warehouse?->name ?? '—' }}</td>
                            <td class="small">{{ $income->user?->name }}</td>
                            <td class="text-end fw-semibold text-success">{{ money((float) $income->amount) }}</td>
                            <td class="text-end small text-secondary">{{ $income->income_date?->format('d M Y') }}</td>
                            <td class="text-end">
                                @can('incomes.delete')
                                    <form method="POST" action="{{ route('incomes.destroy', $income) }}" data-confirm="Delete income {{ $income->reference_no }}?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-empty-state icon="bi-cash-stack" title="No other income recorded" message="Add non-sales income to keep your books complete." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($incomes->hasPages())<div class="card-body border-top">{{ $incomes->links() }}</div>@endif
    </div>
@endsection
