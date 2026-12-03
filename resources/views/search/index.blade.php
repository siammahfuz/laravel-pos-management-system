@extends('layouts.app')
@section('title', 'Search')

@section('content')
    <x-page-header title="Search Results" :subtitle="$term !== '' ? 'Matches for “'.$term.'”' : 'Enter a search term in the top bar'">
        <x-slot:actions>
            <form method="GET" action="{{ route('global.search') }}" class="d-flex gap-2">
                <input type="search" name="q" value="{{ $term }}" class="form-control" placeholder="Search anything…">
                <button class="btn btn-primary"><i class="bi bi-search"></i></button>
            </form>
        </x-slot:actions>
    </x-page-header>

    @if ($term === '')
        <x-empty-state icon="bi-search" title="Start typing to search" message="Search across products, sales, purchases and customers." />
    @else
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between"><span><i class="bi bi-box me-1 text-primary"></i> Products</span><span class="badge badge-soft-primary">{{ $products->count() }}</span></div>
                    <div class="list-group list-group-flush">
                        @forelse ($products as $product)
                            <a href="{{ route('products.show', $product) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <span><span class="fw-semibold">{{ $product->name }}</span> <span class="text-secondary small d-block">{{ $product->sku }} · {{ $product->category?->name ?? 'Uncategorised' }}</span></span>
                                <span class="fw-semibold">{{ money((float) $product->selling_price) }}</span>
                            </a>
                        @empty
                            <div class="list-group-item text-center text-secondary py-4">No matching products.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between"><span><i class="bi bi-people me-1 text-primary"></i> Customers</span><span class="badge badge-soft-primary">{{ $customers->count() }}</span></div>
                    <div class="list-group list-group-flush">
                        @forelse ($customers as $customer)
                            <a href="{{ route('customers.show', $customer) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <span><span class="fw-semibold">{{ $customer->name }}</span> <span class="text-secondary small d-block">{{ $customer->phone ?? $customer->email ?? 'No contact' }}</span></span>
                                <span class="fw-semibold {{ (float) $customer->balance > 0 ? 'text-danger' : 'text-success' }}">{{ money((float) $customer->balance) }}</span>
                            </a>
                        @empty
                            <div class="list-group-item text-center text-secondary py-4">No matching customers.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between"><span><i class="bi bi-receipt me-1 text-primary"></i> Sales</span><span class="badge badge-soft-primary">{{ $sales->count() }}</span></div>
                    <div class="list-group list-group-flush">
                        @forelse ($sales as $sale)
                            <a href="{{ route('sales.show', $sale) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <span><span class="fw-semibold">{{ $sale->invoice_no }}</span> <span class="text-secondary small d-block">{{ $sale->customer?->name ?? 'Walk-in' }} · {{ $sale->sale_date?->format('d M Y') }}</span></span>
                                <span class="fw-semibold">{{ money((float) $sale->grand_total) }}</span>
                            </a>
                        @empty
                            <div class="list-group-item text-center text-secondary py-4">No matching sales.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between"><span><i class="bi bi-box-seam me-1 text-primary"></i> Purchases</span><span class="badge badge-soft-primary">{{ $purchases->count() }}</span></div>
                    <div class="list-group list-group-flush">
                        @forelse ($purchases as $purchase)
                            <a href="{{ route('purchases.show', $purchase) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <span><span class="fw-semibold">{{ $purchase->reference_no }}</span> <span class="text-secondary small d-block">{{ $purchase->supplier?->name }} · {{ $purchase->purchase_date?->format('d M Y') }}</span></span>
                                <span class="fw-semibold">{{ money((float) $purchase->grand_total) }}</span>
                            </a>
                        @empty
                            <div class="list-group-item text-center text-secondary py-4">No matching purchases.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
