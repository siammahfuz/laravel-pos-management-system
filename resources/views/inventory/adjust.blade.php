@extends('layouts.app')
@section('title', 'Stock Adjustment')

@section('content')
    <x-page-header title="Stock Adjustment" subtitle="Set the exact on-hand quantity for a product in a warehouse" :breadcrumbs="['Stock Overview' => route('inventory.index'), 'Adjustment' => '#']" />

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">Adjustment Details</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('inventory.adjust') }}" data-loading id="adjustForm">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Warehouse <span class="text-danger">*</span></label>
                                <select name="warehouse_id" id="adjustWarehouse" class="form-select" required>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" @selected((int) old('warehouse_id', $selectedWarehouse) === $warehouse->id)>{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Product <span class="text-danger">*</span></label>
                                <select name="product_id" id="adjustProduct" class="form-select tom-select" required>
                                    <option value="">Select a product…</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" @selected((int) old('product_id', $selectedProduct) === $product->id)>{{ $product->name }} ({{ $product->sku ?? $product->barcode }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <div class="alert alert-light border d-flex justify-content-between align-items-center mb-0">
                                    <span class="text-secondary"><i class="bi bi-info-circle me-1"></i> Current stock in selected warehouse</span>
                                    <span class="fw-bold fs-5" id="currentStock">—</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">New Quantity <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="quantity" value="{{ old('quantity') }}" class="form-control form-control-lg @error('quantity') is-invalid @enderror" required>
                                @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Reason / Note <span class="text-danger">*</span></label>
                                <input type="text" name="note" value="{{ old('note') }}" class="form-control @error('note') is-invalid @enderror" placeholder="Stock count, damage, correction…" required>
                                @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <div class="alert alert-warning small mb-0">
                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                    Adjustments are permanent and recorded in the stock movement audit trail. Negative quantities are not allowed.
                                </div>
                            </div>
                            <div class="col-12 d-flex gap-2">
                                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Save Adjustment</button>
                                <a href="{{ route('inventory.index') }}" class="btn btn-light">Cancel</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><i class="bi bi-lightbulb me-1 text-primary"></i> How adjustments work</div>
                <div class="card-body small text-secondary">
                    <p>Enter the <strong>actual counted quantity</strong>, not the difference. The system replaces the current stock level and records the difference as an adjustment.</p>
                    <ul class="mb-0 ps-3">
                        <li>Use it after physical stock counts.</li>
                        <li>Record damaged or expired goods with a clear note.</li>
                        <li>Every adjustment is attributed to your user account.</li>
                        <li>Sales, purchases and transfers already update stock automatically.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const warehouse = document.getElementById('adjustWarehouse');
            const product = document.getElementById('adjustProduct');
            const current = document.getElementById('currentStock');
            const lookupUrl = @json(route('inventory.lookup'));

            async function loadStock() {
                if (!warehouse.value || !product.value) {
                    current.textContent = '—';
                    return;
                }
                current.textContent = 'Loading…';
                try {
                    const params = new URLSearchParams({ warehouse_id: warehouse.value, product_id: product.value });
                    const response = await fetch(`${lookupUrl}?${params}`, { headers: { Accept: 'application/json' } });
                    const data = await response.json();
                    current.textContent = Number(data.quantity || 0).toFixed(2);
                } catch (error) {
                    current.textContent = 'Unavailable';
                }
            }

            warehouse.addEventListener('change', loadStock);
            if (product.tomselect) {
                product.tomselect.on('change', loadStock);
            } else {
                product.addEventListener('change', loadStock);
            }
            loadStock();
        });
    </script>
@endpush
