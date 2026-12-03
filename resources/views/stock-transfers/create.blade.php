@extends('layouts.app')
@section('title', 'New Stock Transfer')

@section('content')
    <x-page-header title="New Stock Transfer" subtitle="Move products from one warehouse to another" :breadcrumbs="['Stock Transfers' => route('stock-transfers.index'), 'Create' => '#']" />

    <form method="POST" action="{{ route('stock-transfers.store') }}" data-loading id="transferForm">
        @csrf
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-header">Transfer Route</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">From Warehouse <span class="text-danger">*</span></label>
                                <select name="from_warehouse_id" id="fromWarehouse" class="form-select" required>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" @selected(old('from_warehouse_id', \App\Models\Warehouse::default()?->id) == $warehouse->id)>{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">To Warehouse <span class="text-danger">*</span></label>
                                <select name="to_warehouse_id" id="toWarehouse" class="form-select" required>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" @selected(old('to_warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Note</label>
                                <input type="text" name="note" value="{{ old('note') }}" class="form-control" placeholder="Reason or reference for this transfer">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Products to Transfer</span>
                        <button type="button" class="btn btn-sm btn-light" id="addTransferRow"><i class="bi bi-plus-lg me-1"></i> Add Row</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0" id="transferItems">
                            <thead>
                                <tr>
                                    <th style="min-width:240px;">Product</th>
                                    <th style="width:150px;">Quantity</th>
                                    <th class="text-end" style="width:120px;">Unit Cost</th>
                                    <th style="width:40px;"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="card-body border-top text-secondary small">
                        <i class="bi bi-info-circle me-1"></i> Stock is checked in the source warehouse before the transfer is saved.
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body d-grid gap-2">
                        <button class="btn btn-primary btn-lg"><i class="bi bi-check2 me-1"></i> Complete Transfer</button>
                        <a href="{{ route('stock-transfers.index') }}" class="btn btn-light">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <template id="transferRowTemplate">
        <tr>
            <td>
                <select name="items[__INDEX__][product_id]" class="form-select form-select-sm product-select" required>
                    <option value="">Select product</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" data-cost="{{ $product->purchase_price }}">{{ $product->name }} ({{ $product->sku }})</option>
                    @endforeach
                </select>
            </td>
            <td><input type="number" step="0.01" min="0.01" name="items[__INDEX__][quantity]" class="form-control form-control-sm text-end" value="1" required></td>
            <td class="text-end text-secondary small unit-cost">0.00</td>
            <td><button type="button" class="btn btn-sm btn-light text-danger remove-row"><i class="bi bi-x-lg"></i></button></td>
        </tr>
    </template>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const body = document.querySelector('#transferItems tbody');
            const template = document.getElementById('transferRowTemplate').innerHTML;
            const from = document.getElementById('fromWarehouse');
            const to = document.getElementById('toWarehouse');
            let index = 0;

            function syncWarehouses() {
                [...to.options].forEach((option) => {
                    option.disabled = option.value !== '' && option.value === from.value;
                });
                if (to.value === from.value) {
                    const other = [...to.options].find((option) => option.value && option.value !== from.value);
                    if (other) to.value = other.value;
                }
            }

            function addRow() {
                body.insertAdjacentHTML('beforeend', template.replaceAll('__INDEX__', index++));
            }

            document.getElementById('addTransferRow').addEventListener('click', addRow);

            body.addEventListener('click', (event) => {
                const button = event.target.closest('.remove-row');
                if (!button) return;
                button.closest('tr').remove();
            });

            body.addEventListener('change', (event) => {
                if (!event.target.classList.contains('product-select')) return;
                const option = event.target.selectedOptions[0];
                const cell = event.target.closest('tr').querySelector('.unit-cost');
                cell.textContent = option?.dataset.cost ? Number(option.dataset.cost).toFixed(2) : '0.00';
            });

            from.addEventListener('change', syncWarehouses);

            syncWarehouses();
            addRow();
            addRow();
        });
    </script>
@endpush
