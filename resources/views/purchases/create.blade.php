@extends('layouts.app')
@section('title', 'New Purchase')

@section('content')
    <x-page-header title="New Purchase" subtitle="Receive stock from a supplier" :breadcrumbs="['Purchases' => route('purchases.index'), 'Create' => '#']" />

    <form method="POST" action="{{ route('purchases.store') }}" data-loading id="purchaseForm">
        @csrf
        <input type="hidden" name="client_token" value="{{ \Illuminate\Support\Str::random(40) }}">

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-header">Supplier &amp; Warehouse</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" class="form-select" required>
                                    <option value="">Select supplier</option>
                                    @foreach ($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}" @selected(old('supplier_id', $selectedSupplier) == $supplier->id)>{{ $supplier->name }} @if($supplier->company_name) ({{ $supplier->company_name }}) @endif</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Warehouse <span class="text-danger">*</span></label>
                                <select name="warehouse_id" class="form-select" required>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" @selected(old('warehouse_id', \App\Models\Warehouse::default()?->id) == $warehouse->id)>{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Purchase Date</label>
                                <input type="date" name="purchase_date" value="{{ old('purchase_date', now()->format('Y-m-d')) }}" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Supplier Invoice Ref</label>
                                <input type="text" name="reference_no" value="{{ old('reference_no') }}" class="form-control" placeholder="Optional">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Note</label>
                                <input type="text" name="note" value="{{ old('note') }}" class="form-control" placeholder="Optional">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Products</span>
                        <button type="button" class="btn btn-sm btn-light" id="addPurchaseRow"><i class="bi bi-plus-lg me-1"></i> Add Row</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0" id="purchaseItems">
                            <thead>
                                <tr>
                                    <th style="min-width:200px;">Product</th>
                                    <th style="width:90px;">Qty</th>
                                    <th style="width:120px;">Unit Cost</th>
                                    <th style="width:110px;">Discount</th>
                                    <th style="width:110px;">Tax</th>
                                    <th class="text-end" style="width:110px;">Line Total</th>
                                    <th style="width:40px;"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="card-body border-top text-secondary small">
                        <i class="bi bi-info-circle me-1"></i> Product cost prices are updated to the values entered here.
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header">Summary</div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Subtotal</span><span class="fw-semibold" id="purchaseSubtotal">{{ money(0) }}</span></div>
                        <div class="mb-2">
                            <label class="form-label small">Order Discount</label>
                            <input type="number" step="0.01" min="0" name="discount_amount" id="purchaseDiscount" value="{{ old('discount_amount', 0) }}" class="form-control">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Shipping</label>
                            <input type="number" step="0.01" min="0" name="shipping_amount" id="purchaseShipping" value="{{ old('shipping_amount', 0) }}" class="form-control">
                        </div>
                        <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Tax (line)</span><span id="purchaseTax">{{ money(0) }}</span></div>
                        <hr>
                        <div class="d-flex justify-content-between mb-2"><span class="fw-bold">Grand Total</span><span class="fw-bold fs-5" id="purchaseTotal">{{ money(0) }}</span></div>
                        <div class="mb-2">
                            <label class="form-label small">Paid Now</label>
                            <input type="number" step="0.01" min="0" name="paid_amount" id="purchasePaid" value="{{ old('paid_amount', 0) }}" class="form-control">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Payment Method</label>
                            <select name="payment_method_id" class="form-select">
                                <option value="">Not paid / on credit</option>
                                @foreach ($paymentMethods as $method)
                                    <option value="{{ $method->id }}">{{ $method->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="d-flex justify-content-between"><span class="text-secondary">Balance Due</span><span class="fw-semibold text-danger" id="purchaseDue">{{ money(0) }}</span></div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body d-grid gap-2">
                        <button class="btn btn-primary btn-lg"><i class="bi bi-check2 me-1"></i> Save Purchase</button>
                        <a href="{{ route('purchases.index') }}" class="btn btn-light">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <template id="purchaseRowTemplate">
        <tr>
            <td>
                <select name="items[__INDEX__][product_id]" class="form-select form-select-sm product-select" required>
                    <option value="">Select product</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" data-cost="{{ $product->purchase_price }}" data-tax="{{ $product->tax_rate }}">{{ $product->name }} ({{ $product->sku }})</option>
                    @endforeach
                </select>
            </td>
            <td><input type="number" step="0.01" min="0.01" name="items[__INDEX__][quantity]" class="form-control form-control-sm text-end qty" value="1" required></td>
            <td><input type="number" step="0.01" min="0" name="items[__INDEX__][unit_cost]" class="form-control form-control-sm text-end cost" value="0" required></td>
            <td><input type="number" step="0.01" min="0" name="items[__INDEX__][discount_amount]" class="form-control form-control-sm text-end line-discount" value="0"></td>
            <td><input type="number" step="0.01" min="0" name="items[__INDEX__][tax_amount]" class="form-control form-control-sm text-end line-tax" value="0"></td>
            <td class="text-end fw-semibold line-total">0.00</td>
            <td><button type="button" class="btn btn-sm btn-light text-danger remove-row"><i class="bi bi-x-lg"></i></button></td>
        </tr>
    </template>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const body = document.querySelector('#purchaseItems tbody');
            const template = document.getElementById('purchaseRowTemplate').innerHTML;
            const currency = document.body.dataset.currency || '';
            const position = document.body.dataset.currencyPosition || 'before';
            let index = 0;

            const money = (value) => position === 'after'
                ? `${Number(value).toFixed(2)} ${currency}`
                : `${currency}${Number(value).toFixed(2)}`;

            function addRow() {
                body.insertAdjacentHTML('beforeend', template.replaceAll('__INDEX__', index++));
            }

            function recalc() {
                let subtotal = 0;
                let tax = 0;

                body.querySelectorAll('tr').forEach((row) => {
                    const qty = parseFloat(row.querySelector('.qty')?.value) || 0;
                    const cost = parseFloat(row.querySelector('.cost')?.value) || 0;
                    const discount = parseFloat(row.querySelector('.line-discount')?.value) || 0;
                    const lineTax = parseFloat(row.querySelector('.line-tax')?.value) || 0;
                    const line = Math.max(0, qty * cost - discount + lineTax);

                    subtotal += qty * cost;
                    tax += lineTax;

                    const cell = row.querySelector('.line-total');
                    if (cell) cell.textContent = line.toFixed(2);
                });

                const discount = parseFloat(document.getElementById('purchaseDiscount').value) || 0;
                const shipping = parseFloat(document.getElementById('purchaseShipping').value) || 0;
                const paid = parseFloat(document.getElementById('purchasePaid').value) || 0;
                const total = Math.max(0, subtotal - discount + tax + shipping);

                document.getElementById('purchaseSubtotal').textContent = money(subtotal);
                document.getElementById('purchaseTax').textContent = money(tax);
                document.getElementById('purchaseTotal').textContent = money(total);
                document.getElementById('purchaseDue').textContent = money(Math.max(0, total - paid));
            }

            document.getElementById('addPurchaseRow').addEventListener('click', () => { addRow(); recalc(); });

            body.addEventListener('click', (event) => {
                const button = event.target.closest('.remove-row');
                if (!button) return;
                button.closest('tr').remove();
                recalc();
            });

            body.addEventListener('change', (event) => {
                if (event.target.classList.contains('product-select')) {
                    const option = event.target.selectedOptions[0];
                    const row = event.target.closest('tr');
                    const cost = row.querySelector('.cost');
                    if (option && option.dataset.cost !== undefined) {
                        cost.value = parseFloat(option.dataset.cost).toFixed(2);
                    }
                }
                recalc();
            });

            body.addEventListener('input', recalc);
            ['purchaseDiscount', 'purchaseShipping', 'purchasePaid'].forEach((id) => {
                document.getElementById(id).addEventListener('input', recalc);
            });

            addRow();
            addRow();
            recalc();
        });
    </script>
@endpush
