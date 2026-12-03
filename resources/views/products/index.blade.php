@extends('layouts.app')
@section('title', 'Products')

@section('content')
    <x-page-header title="Products" subtitle="Manage your catalogue, pricing and stock thresholds">
        <x-slot:actions>
            @can('products.export')
                <a href="{{ route('products.export') }}" class="btn btn-light"><i class="bi bi-download me-1"></i> Export</a>
            @endcan
            @can('products.import')
                <a href="{{ route('products.import.form') }}" class="btn btn-light"><i class="bi bi-upload me-1"></i> Import</a>
            @endcan
            @can('products.create')
                <a href="{{ route('products.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Product</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if (session('import_errors'))
        <div class="alert alert-warning">
            <strong>Import warnings</strong>
            <ul class="mb-0 ps-3 mt-1">
                @foreach (session('import_errors') as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Name, SKU or barcode">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Brand</label>
                    <select name="brand" class="form-select">
                        <option value="">All brands</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}" @selected(request('brand') == $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Stock</label>
                    <select name="stock" class="form-select">
                        <option value="">All stock</option>
                        <option value="low" @selected(request('stock') === 'low')>Low stock</option>
                        <option value="out" @selected(request('stock') === 'out')>Out of stock</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('products.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Cost</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $product->image_url }}" alt="" class="rounded-2" style="width:38px;height:38px;object-fit:cover;">
                                    <div>
                                        <a href="{{ route('products.show', $product) }}" class="fw-semibold d-block">{{ $product->name }}</a>
                                        <span class="text-secondary" style="font-size:.72rem;">{{ $product->sku }} @if($product->barcode) · {{ $product->barcode }} @endif</span>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $product->category?->name ?? '—' }}@if($product->subcategory)<div class="text-secondary" style="font-size:.72rem;">{{ $product->subcategory->name }}</div>@endif</td>
                            <td>{{ money((float) $product->purchase_price) }}</td>
                            <td class="fw-semibold">{{ money((float) $product->selling_price) }}</td>
                            <td>
                                @php $stock = (float) ($product->total_stock ?? 0); @endphp
                                @if ($stock <= 0)
                                    <span class="badge badge-soft-danger">Out</span>
                                @elseif ($stock <= (float) $product->min_stock)
                                    <span class="badge badge-soft-warning">{{ number_format($stock, 2) }}</span>
                                @else
                                    <span class="badge badge-soft-success">{{ number_format($stock, 2) }}</span>
                                @endif
                            </td>
                            <td><x-status-badge :status="$product->status" /></td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('products.barcode', $product) }}" class="btn btn-light" title="Barcode"><i class="bi bi-upc-scan"></i></a>
                                    @can('products.edit')
                                        <a href="{{ route('products.edit', $product) }}" class="btn btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                    @can('products.delete')
                                        <form method="POST" action="{{ route('products.destroy', $product) }}" data-confirm="Delete {{ $product->name }}? This cannot be undone.">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-light text-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty-state icon="bi-box" title="No products found" message="Add your first product or import a catalogue." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="card-body border-top">{{ $products->links() }}</div>
        @endif
    </div>
@endsection
