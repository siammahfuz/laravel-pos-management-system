@extends('layouts.app')
@section('title', 'Stock Overview')

@section('content')
    <x-page-header title="Stock Overview" subtitle="Live quantities and valuation across your warehouses">
        <x-slot:actions>
            @can('inventory.adjust')
                <a href="{{ route('inventory.adjust.form') }}" class="btn btn-light"><i class="bi bi-sliders me-1"></i> Adjust Stock</a>
            @endcan
            <a href="{{ route('inventory.movements') }}" class="btn btn-light"><i class="bi bi-clock-history me-1"></i> Movements</a>
            <a href="{{ route('inventory.index', request()->query()) }}" class="btn btn-primary" onclick="window.print();return false;"><i class="bi bi-printer me-1"></i> Print</a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-3">
        <div class="col-sm-4"><x-stat-card label="Stocked SKUs" :value="number_format($summary['skus'])" icon="bi-boxes" tone="primary" /></div>
        <div class="col-sm-4"><x-stat-card label="Units on Hand" :value="number_format((float) $summary['units'], 2)" icon="bi-stack" tone="info" /></div>
        <div class="col-sm-4"><x-stat-card label="Inventory Cost Value" :value="money((float) $summary['value'])" icon="bi-cash-stack" tone="success" /></div>
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Product name, SKU or barcode">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Warehouse</label>
                    <select name="warehouse" class="form-select">
                        <option value="">All warehouses</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((int) $warehouseId === $warehouse->id)>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Stock Level</label>
                    <select name="stock" class="form-select">
                        <option value="">All levels</option>
                        <option value="low" @selected(request('stock') === 'low')>Low stock</option>
                        <option value="out" @selected(request('stock') === 'out')>Out of stock</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('inventory.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Warehouse</th>
                        <th class="text-end">On Hand</th>
                        <th class="text-end">Min Stock</th>
                        <th class="text-end">Cost Value</th>
                        <th class="text-end">Retail Value</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stocks as $stock)
                        @php
                            $quantity = (float) $stock->quantity;
                            $min = (float) ($stock->product?->min_stock ?? 0);
                            $status = $quantity <= 0 ? 'out' : ($quantity <= $min ? 'low' : 'active');
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $stock->product?->name }}</div>
                                <div class="text-secondary" style="font-size:.72rem;">{{ $stock->product?->sku }} @if($stock->product?->category) · {{ $stock->product->category->name }} @endif</div>
                            </td>
                            <td>{{ $stock->warehouse?->name }}</td>
                            <td class="text-end fw-semibold">{{ number_format($quantity, 2) }} {{ $stock->product?->unit?->short_name }}</td>
                            <td class="text-end">{{ number_format($min, 2) }}</td>
                            <td class="text-end">{{ money($quantity * (float) $stock->product?->purchase_price) }}</td>
                            <td class="text-end">{{ money($quantity * (float) $stock->product?->selling_price) }}</td>
                            <td>
                                @if ($status === 'out')
                                    <span class="badge badge-soft-danger">Out of stock</span>
                                @elseif ($status === 'low')
                                    <span class="badge badge-soft-warning">Low stock</span>
                                @else
                                    <span class="badge badge-soft-success">In stock</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty-state icon="bi-stack" title="No stock records" message="Receive a purchase to add stock to your warehouses." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($stocks->hasPages())<div class="card-body border-top">{{ $stocks->links() }}</div>@endif
    </div>
@endsection
