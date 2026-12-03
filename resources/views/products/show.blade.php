@extends('layouts.app')
@section('title', $product->name)

@section('content')
    <x-page-header :title="$product->name" :subtitle="$product->sku" :breadcrumbs="['Products' => route('products.index'), 'Details' => '#']">
        <x-slot:actions>
            <a href="{{ route('products.barcode', $product) }}" class="btn btn-light"><i class="bi bi-upc-scan me-1"></i> Barcode</a>
            @can('products.edit')
                <a href="{{ route('products.edit', $product) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> Edit</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="card-img-top" style="height:260px;object-fit:cover;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 mb-0">Pricing</h2>
                        <x-status-badge :status="$product->status" />
                    </div>
                    <table class="table table-sm mb-0">
                        <tr><td class="text-secondary">Cost</td><td class="text-end fw-semibold">{{ money((float) $product->purchase_price) }}</td></tr>
                        <tr><td class="text-secondary">Retail</td><td class="text-end fw-semibold">{{ money((float) $product->selling_price) }}</td></tr>
                        <tr><td class="text-secondary">Wholesale</td><td class="text-end">{{ money((float) $product->wholesale_price) }}</td></tr>
                        <tr><td class="text-secondary">Tax</td><td class="text-end">{{ number_format((float) $product->tax_rate, 2) }}%</td></tr>
                        <tr><td class="text-secondary">Low stock alert</td><td class="text-end">{{ number_format((float) $product->min_stock, 2) }}</td></tr>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Details</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><td class="text-secondary">Category</td><td class="text-end">{{ $product->category?->name ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Subcategory</td><td class="text-end">{{ $product->subcategory?->name ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Brand</td><td class="text-end">{{ $product->brand?->name ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Unit</td><td class="text-end">{{ $product->unit?->name ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Type</td><td class="text-end">{{ $product->productType?->name ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Barcode</td><td class="text-end">{{ $product->barcode ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Expiry</td><td class="text-end">{{ $product->expiry_date?->format('d M Y') ?? '—' }}</td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">Stock by Warehouse</div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Warehouse</th><th class="text-end">Quantity</th></tr></thead>
                        <tbody>
                            @forelse ($stocks as $stock)
                                <tr>
                                    <td>{{ $stock->warehouse?->name }}</td>
                                    <td class="text-end fw-semibold {{ (float) $stock->quantity <= 0 ? 'text-danger' : '' }}">{{ number_format((float) $stock->quantity, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-secondary py-3">No warehouse stock recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">Recent Stock Movements</div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Date</th><th>Type</th><th>Warehouse</th><th class="text-end">Qty</th><th class="text-end">Balance</th></tr></thead>
                        <tbody>
                            @forelse ($movements as $movement)
                                <tr>
                                    <td class="small">{{ $movement->moved_at?->format('d M Y H:i') }}</td>
                                    <td><span class="badge badge-soft-secondary">{{ ucfirst(str_replace('_', ' ', $movement->type)) }}</span></td>
                                    <td>{{ $movement->warehouse?->name }}</td>
                                    <td class="text-end {{ (float) $movement->quantity < 0 ? 'text-danger' : 'text-success' }}">{{ (float) $movement->quantity > 0 ? '+' : '' }}{{ number_format((float) $movement->quantity, 2) }}</td>
                                    <td class="text-end">{{ number_format((float) $movement->balance_after, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-secondary py-3">No movements yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Recent Sales</div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Invoice</th><th>Customer</th><th class="text-end">Qty</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                            @forelse ($recentSales as $item)
                                <tr>
                                    <td><a href="{{ route('sales.show', $item->sale) }}" class="fw-semibold">{{ $item->sale?->invoice_no }}</a></td>
                                    <td>{{ $item->sale?->customer?->name ?? 'Walk-in' }}</td>
                                    <td class="text-end">{{ number_format((float) $item->quantity, 2) }}</td>
                                    <td class="text-end">{{ money((float) $item->total) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-secondary py-3">Not sold yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
