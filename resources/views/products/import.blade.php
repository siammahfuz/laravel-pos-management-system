@extends('layouts.app')
@section('title', 'Import Products')

@section('content')
    <x-page-header title="Import Products" subtitle="Bulk upload your catalogue from a CSV file" :breadcrumbs="['Products' => route('products.index'), 'Import' => '#']" />

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('products.import') }}" enctype="multipart/form-data" data-loading>
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">CSV File <span class="text-danger">*</span></label>
                            <input type="file" name="file" accept=".csv,text/csv" class="form-control" required>
                            <div class="form-text">Required columns: Name, Category, Purchase Price, Selling Price.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Stock Warehouse <span class="text-danger">*</span></label>
                            <select name="warehouse_id" class="form-select" required>
                                @foreach (\App\Models\Warehouse::active()->orderBy('name')->get() as $warehouse)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Opening stock from the file is added to this warehouse.</div>
                        </div>
                        <button class="btn btn-primary"><i class="bi bi-upload me-1"></i> Upload &amp; Import</button>
                        <a href="{{ route('products.import.template') }}" class="btn btn-light"><i class="bi bi-download me-1"></i> Download Template</a>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Column Reference</div>
                <div class="card-body small">
                    <p class="text-secondary">The first row must contain headers. Optional columns are used when present.</p>
                    <table class="table table-sm mb-0">
                        <tr><td><code>Name</code></td><td>Required</td></tr>
                        <tr><td><code>SKU</code></td><td>Auto-generated if blank</td></tr>
                        <tr><td><code>Barcode</code></td><td>Auto-generated if blank</td></tr>
                        <tr><td><code>Category</code></td><td>Required, created if new</td></tr>
                        <tr><td><code>Brand</code></td><td>Optional</td></tr>
                        <tr><td><code>Unit</code></td><td>Optional</td></tr>
                        <tr><td><code>Purchase Price</code></td><td>Required</td></tr>
                        <tr><td><code>Selling Price</code></td><td>Required</td></tr>
                        <tr><td><code>Tax Rate</code></td><td>Optional, default 0</td></tr>
                        <tr><td><code>Min Stock</code></td><td>Optional, default 5</td></tr>
                        <tr><td><code>Opening Stock</code></td><td>Optional</td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
