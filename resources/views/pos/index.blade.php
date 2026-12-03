@extends('layouts.app')
@section('title', 'POS Terminal')

@push('head')
    <style>main.content { padding: 0 !important; }</style>
@endpush

@section('content')
    <div class="pos-page" id="posApp"
         data-products-url="{{ route('pos.products') }}"
         data-barcode-url="{{ route('pos.barcode') }}"
         data-checkout-url="{{ route('pos.checkout') }}"
         data-hold-url="{{ route('pos.hold') }}"
         data-customer-url="{{ route('pos.quick-customer') }}">

        <section class="pos-products">
            <div class="pos-search-bar">
                <div class="input-group flex-grow-1">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="search" id="posSearch" class="form-control" placeholder="Search products by name, SKU or barcode…" autocomplete="off">
                </div>
                <div class="input-group" style="max-width:280px;">
                    <span class="input-group-text bg-white"><i class="bi bi-upc-scan"></i></span>
                    <input type="text" id="posBarcode" class="form-control" placeholder="Scan barcode + Enter" autocomplete="off">
                </div>
                <select id="posWarehouse" class="form-select" style="max-width:190px;">
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected($warehouse->id === $activeWarehouse->id)>{{ $warehouse->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-2" id="posCategories">
                <button type="button" class="btn btn-sm btn-primary" data-category="">All Items</button>
                @foreach ($categories as $category)
                    <button type="button" class="btn btn-sm btn-light" data-category="{{ $category->id }}">{{ $category->name }}</button>
                @endforeach
            </div>

            <div class="pos-grid" id="posGrid">
                <div class="pos-empty"><i class="bi bi-box-seam"></i>Loading products…</div>
            </div>
        </section>

        <aside class="pos-cart">
            <div class="pos-cart-header">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div>
                        <div class="fw-bold"><i class="bi bi-basket3 me-1 text-primary"></i> Current Sale</div>
                        <div class="text-secondary small" id="cartCount">0 items</div>
                    </div>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-light" id="holdSale" title="Hold sale"><i class="bi bi-pause-circle"></i></button>
                        <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#heldSalesModal" title="Resume sale"><i class="bi bi-clock-history"></i></button>
                        <button type="button" class="btn btn-sm btn-light text-danger" id="clearCart" title="Clear cart"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-7">
                        <select id="posCustomer" class="form-select form-select-sm">
                            <option value="">Walk-in Customer</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}{{ $customer->phone ? ' — '.$customer->phone : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-5">
                        <button type="button" class="btn btn-sm btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#quickCustomerModal"><i class="bi bi-person-plus me-1"></i> New</button>
                    </div>
                </div>
            </div>

            <div class="pos-cart-items" id="cartItems">
                <div class="pos-empty"><i class="bi bi-basket"></i>Cart is empty.<br><span class="small">Tap a product or scan a barcode.</span></div>
            </div>

            <div class="pos-cart-footer">
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">{{ currency_symbol() }}</span>
                            <input type="number" step="0.01" min="0" id="cartDiscount" class="form-control" placeholder="Discount" value="0">
                        </div>
                    </div>
                    <div class="col-6">
                        <select id="cartDiscountType" class="form-select form-select-sm">
                            <option value="fixed">Discount ({{ currency_symbol() }})</option>
                            <option value="percent">Discount (%)</option>
                        </select>
                    </div>
                </div>

                <div class="pos-total-line"><span>Subtotal</span><span id="posSubtotal">{{ money(0) }}</span></div>
                <div class="pos-total-line"><span>Discount</span><span id="posDiscount">-{{ money(0) }}</span></div>
                <div class="pos-total-line"><span>Tax</span><span id="posTax">{{ money(0) }}</span></div>
                <div class="pos-total-line grand"><span>Total</span><span id="posTotal">{{ money(0) }}</span></div>

                <div class="pos-actions">
                    <button type="button" class="btn btn-light" id="holdSaleAlt"><i class="bi bi-pause-circle me-1"></i> Hold</button>
                    <button type="button" class="btn btn-light" id="clearCartAlt"><i class="bi bi-x-circle me-1"></i> Clear</button>
                    <button type="button" class="btn btn-primary btn-checkout" id="checkoutButton" disabled>
                        <i class="bi bi-credit-card me-1"></i> Charge <span id="checkoutTotal">{{ money(0) }}</span>
                    </button>
                </div>
            </div>
        </aside>
    </div>

    {{-- Payment modal --}}
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header border-0">
                    <h5 class="modal-title"><i class="bi bi-credit-card me-1 text-primary"></i> Take Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-0">
                    <div class="d-flex justify-content-between align-items-center mb-3 p-3 rounded-3" style="background: var(--pos-surface-2);">
                        <span class="text-secondary">Amount due</span>
                        <span class="fs-4 fw-bold" id="paymentDue">{{ money(0) }}</span>
                    </div>

                    <div id="paymentRows" class="d-grid gap-2"></div>

                    <button type="button" class="btn btn-sm btn-light mt-2" id="addPaymentRow"><i class="bi bi-plus-lg me-1"></i> Add split payment</button>

                    <div class="row g-2 mt-3">
                        <div class="col-6">
                            <label class="form-label small">Amount Tendered</label>
                            <div class="input-group">
                                <span class="input-group-text">{{ currency_symbol() }}</span>
                                <input type="number" step="0.01" min="0" id="paymentTendered" class="form-control" readonly>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Change / Due</label>
                            <div class="input-group">
                                <span class="input-group-text">{{ currency_symbol() }}</span>
                                <input type="text" id="paymentChange" class="form-control" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-warning small mt-3 mb-0 d-none" id="creditNotice">
                        <i class="bi bi-exclamation-triangle me-1"></i> This sale is not fully paid. Select a customer to record the balance as credit (due).
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary btn-lg" id="completeSale"><i class="bi bi-check2-circle me-1"></i> Complete Sale</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Success modal --}}
    <div class="modal fade" id="saleSuccessModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 text-center">
                <div class="modal-body p-4">
                    <div class="d-grid mx-auto mb-3 rounded-circle" style="width:70px;height:70px;place-items:center;background:#d1fae5;color:#047857;">
                        <i class="bi bi-check-lg fs-2"></i>
                    </div>
                    <h4 class="mb-1">Sale Completed</h4>
                    <p class="text-secondary mb-1" id="successInvoice"></p>
                    <div class="fs-3 fw-bold mb-1" id="successTotal"></div>
                    <p class="text-secondary mb-3" id="successChange"></p>
                    <div class="d-grid gap-2">
                        <a href="#" target="_blank" class="btn btn-primary" id="successReceipt"><i class="bi bi-printer me-1"></i> Print Receipt</a>
                        <a href="#" target="_blank" class="btn btn-light" id="successInvoiceLink"><i class="bi bi-file-earmark-text me-1"></i> View Invoice</a>
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal" id="newSaleButton">New Sale</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Held sales modal --}}
    <div class="modal fade" id="heldSalesModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header border-0">
                    <h5 class="modal-title"><i class="bi bi-clock-history me-1 text-primary"></i> Held Sales</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-0">
                    <div class="list-group" id="heldSalesList">
                        @forelse ($heldSales as $held)
                            <div class="list-group-item d-flex justify-content-between align-items-center" data-held-id="{{ $held->id }}">
                                <div>
                                    <div class="fw-semibold">{{ $held->reference_no }}</div>
                                    <div class="text-secondary small">{{ $held->items_count }} items · {{ $held->created_at?->format('d M Y H:i') }}</div>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-primary resume-held" data-id="{{ $held->id }}">Resume</button>
                                    <button type="button" class="btn btn-sm btn-light text-danger delete-held" data-id="{{ $held->id }}"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-secondary py-4" id="noHeldSales">No sales are on hold.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Quick customer modal --}}
    <div class="modal fade" id="quickCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header border-0">
                    <h5 class="modal-title">Quick Add Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-0">
                    <div class="mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" id="quickCustomerName" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" id="quickCustomerPhone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" id="quickCustomerEmail" class="form-control">
                    </div>
                    <div class="text-danger small" id="quickCustomerError"></div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveQuickCustomer">Save Customer</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const app = document.getElementById('posApp');
            const grid = document.getElementById('posGrid');
            const cartBox = document.getElementById('cartItems');
            const search = document.getElementById('posSearch');
            const barcode = document.getElementById('posBarcode');
            const warehouse = document.getElementById('posWarehouse');
            const customerSelect = document.getElementById('posCustomer');
            const discountInput = document.getElementById('cartDiscount');
            const discountType = document.getElementById('cartDiscountType');
            const checkoutButton = document.getElementById('checkoutButton');
            const currency = document.body.dataset.currency || '';
            const pos = document.body.dataset.currencyPosition || 'before';
            const taxRateFallback = 0;

            let products = [];
            let cart = [];
            let category = '';
            let paymentRows = [];
            let clientToken = makeToken();

            const paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
            const successModal = new bootstrap.Modal(document.getElementById('saleSuccessModal'));
            const quickCustomerModal = new bootstrap.Modal(document.getElementById('quickCustomerModal'));

            function makeToken() {
                if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
                return 'tok-' + Date.now() + '-' + Math.random().toString(36).slice(2);
            }

            function fmt(value) {
                const n = (Number(value) || 0).toFixed(2);
                return pos === 'after' ? `${n} ${currency}` : `${currency}${n}`;
            }

            function escapeHtml(value) {
                const div = document.createElement('div');
                div.textContent = value == null ? '' : value;
                return div.innerHTML;
            }

            function stockClass(stock) {
                if (stock <= 0) return 'text-danger';
                return 'text-secondary';
            }

            async function loadProducts() {
                const params = new URLSearchParams({ warehouse_id: warehouse.value });
                if (category) params.set('category', category);
                if (search.value.trim()) params.set('q', search.value.trim());

                grid.innerHTML = '<div class="pos-empty"><i class="bi bi-box-seam"></i>Loading products…</div>';

                try {
                    const response = await fetch(`${app.dataset.productsUrl}?${params}`, { headers: { Accept: 'application/json' } });
                    const data = await response.json();
                    products = data.products || [];
                    renderProducts();
                } catch (error) {
                    grid.innerHTML = '<div class="pos-empty"><i class="bi bi-exclamation-triangle"></i>Could not load products.</div>';
                }
            }

            function renderProducts() {
                if (!products.length) {
                    grid.innerHTML = '<div class="pos-empty"><i class="bi bi-search"></i>No products found.</div>';
                    return;
                }

                grid.innerHTML = products.map((product) => `
                    <button type="button" class="pos-product text-start border-0" data-id="${product.id}" ${product.stock <= 0 ? 'data-out="1"' : ''}>
                        <img src="${escapeHtml(product.image)}" alt="" loading="lazy">
                        <div class="name">${escapeHtml(product.name)}</div>
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <span class="price">${fmt(product.price)}</span>
                            <span class="stock ${stockClass(product.stock)}">${Number(product.stock).toFixed(2)} ${escapeHtml(product.unit || '')}</span>
                        </div>
                    </button>
                `).join('');
            }

            function addProduct(product, quantity = 1) {
                if (!product) return;
                if (Number(product.stock) <= 0) {
                    toast('This product is out of stock in the selected warehouse.', 'warning');
                    return;
                }

                const existing = cart.find((item) => item.id === product.id);

                if (existing) {
                    if (existing.qty + quantity > Number(product.stock)) {
                        toast(`Only ${product.stock} available for ${product.name}.`, 'warning');
                        return;
                    }
                    existing.qty = Number((existing.qty + quantity).toFixed(2));
                } else {
                    cart.push({
                        id: product.id,
                        name: product.name,
                        sku: product.sku,
                        price: Number(product.price),
                        qty: Number(quantity),
                        tax_rate: Number(product.tax_rate || taxRateFallback),
                        stock: Number(product.stock),
                        unit: product.unit || '',
                        image: product.image,
                    });
                }

                renderCart();
            }

            function renderCart() {
                if (!cart.length) {
                    cartBox.innerHTML = '<div class="pos-empty"><i class="bi bi-basket"></i>Cart is empty.<br><span class="small">Tap a product or scan a barcode.</span></div>';
                } else {
                    cartBox.innerHTML = cart.map((item, index) => `
                        <div class="pos-cart-item d-flex gap-2 align-items-start" data-index="${index}">
                            <div class="flex-grow-1 min-w-0">
                                <div class="item-name">${escapeHtml(item.name)}</div>
                                <div class="item-price">${fmt(item.price)} · ${escapeHtml(item.sku)}</div>
                                <div class="d-flex align-items-center gap-2 mt-1">
                                    <div class="qty-control">
                                        <button type="button" data-qty="-1" data-index="${index}"><i class="bi bi-dash"></i></button>
                                        <input type="number" min="0.01" step="0.01" value="${item.qty}" data-qty-input="${index}">
                                        <button type="button" data-qty="1" data-index="${index}"><i class="bi bi-plus"></i></button>
                                    </div>
                                    <span class="text-secondary" style="font-size:.72rem;">Stock: ${item.stock}</span>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold small">${fmt(item.price * item.qty)}</div>
                                <button type="button" class="btn btn-sm btn-link text-danger p-0 mt-1" data-remove="${index}" title="Remove"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                    `).join('');
                }

                const count = cart.reduce((sum, item) => sum + item.qty, 0);
                document.getElementById('cartCount').textContent = `${cart.length} line${cart.length === 1 ? '' : 's'} · ${count.toFixed(2)} qty`;
            }

            function calculateTotals() {
                const gross = cart.reduce((sum, item) => sum + item.price * item.qty, 0);
                const tax = cart.reduce((sum, item) => sum + (item.price * item.qty * item.tax_rate / 100), 0);

                let discount = Number(discountInput.value) || 0;
                if (discountType.value === 'percent') {
                    discount = gross * Math.min(discount, 100) / 100;
                }
                discount = Math.min(discount, gross);

                const total = Math.max(0, gross - discount + tax);

                return {
                    subtotal: gross,
                    discount: discount,
                    tax: tax,
                    total: total,
                };
            }

            function refreshTotals() {
                const totals = calculateTotals();
                document.getElementById('posSubtotal').textContent = fmt(totals.subtotal);
                document.getElementById('posDiscount').textContent = '-' + fmt(totals.discount);
                document.getElementById('posTax').textContent = fmt(totals.tax);
                document.getElementById('posTotal').textContent = fmt(totals.total);
                document.getElementById('checkoutTotal').textContent = fmt(totals.total);
                document.getElementById('paymentDue').textContent = fmt(totals.total);
                checkoutButton.disabled = !cart.length;

                if (document.getElementById('paymentModal').classList.contains('show')) {
                    refreshPayments();
                }
            }

            function addPaymentRow(methodId, amount) {
                const wrapper = document.createElement('div');
                wrapper.className = 'row g-2 align-items-center payment-row';
                wrapper.innerHTML = `
                    <div class="col-7">
                        <select class="form-select form-select-sm payment-method">
                            @foreach ($paymentMethods as $method)
                                <option value="{{ $method->id }}">{{ $method->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-4">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">{{ currency_symbol() }}</span>
                            <input type="number" step="0.01" min="0" class="form-control payment-amount" value="0">
                        </div>
                    </div>
                    <div class="col-1 text-end">
                        <button type="button" class="btn btn-sm btn-light text-danger remove-payment"><i class="bi bi-x-lg"></i></button>
                    </div>
                `;
                document.getElementById('paymentRows').appendChild(wrapper);

                if (methodId) wrapper.querySelector('.payment-method').value = methodId;
                if (amount !== undefined) wrapper.querySelector('.payment-amount').value = amount;

                wrapper.querySelector('.payment-amount').addEventListener('input', refreshPayments);
                wrapper.querySelector('.payment-method').addEventListener('change', refreshPayments);
                wrapper.querySelector('.remove-payment').addEventListener('click', function () {
                    if (document.querySelectorAll('.payment-row').length <= 1) {
                        wrapper.querySelector('.payment-amount').value = 0;
                    } else {
                        wrapper.remove();
                    }
                    refreshPayments();
                });

                refreshPayments();
            }

            function refreshPayments() {
                const totals = calculateTotals();
                let tendered = 0;

                document.querySelectorAll('.payment-row').forEach((row) => {
                    tendered += Number(row.querySelector('.payment-amount').value) || 0;
                });

                const change = tendered - totals.total;
                document.getElementById('paymentTendered').value = tendered.toFixed(2);
                document.getElementById('paymentChange').value = change >= 0 ? `${change.toFixed(2)} change` : `${Math.abs(change).toFixed(2)} due`;

                const notice = document.getElementById('creditNotice');
                if (change < 0 && !customerSelect.value) {
                    notice.classList.remove('d-none');
                } else {
                    notice.classList.add('d-none');
                }
            }

            function resetSale() {
                cart = [];
                discountInput.value = 0;
                discountType.value = 'fixed';
                clientToken = makeToken();
                renderCart();
                refreshTotals();
            }

            function toast(message, type = 'success') {
                window.dispatchEvent(new CustomEvent('pos-toast', { detail: { message, type } }));
            }

            /* Events */
            let searchTimer = null;
            search.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(loadProducts, 250);
            });

            barcode.addEventListener('keydown', async (event) => {
                if (event.key !== 'Enter') return;
                event.preventDefault();
                const code = barcode.value.trim();
                if (!code) return;

                try {
                    const params = new URLSearchParams({ code, warehouse_id: warehouse.value });
                    const response = await fetch(`${app.dataset.barcodeUrl}?${params}`, { headers: { Accept: 'application/json' } });
                    const data = await response.json();

                    if (!response.ok) {
                        toast(data.message || 'Product not found.', 'warning');
                    } else {
                        addProduct(data.product);
                        toast(`${data.product.name} added.`);
                    }
                } catch (error) {
                    toast('Barcode lookup failed.', 'danger');
                }

                barcode.value = '';
            });

            grid.addEventListener('click', (event) => {
                const button = event.target.closest('.pos-product');
                if (!button) return;
                const product = products.find((item) => Number(item.id) === Number(button.dataset.id));
                addProduct(product);
            });

            document.getElementById('posCategories').addEventListener('click', (event) => {
                const button = event.target.closest('[data-category]');
                if (!button) return;
                category = button.dataset.category;
                document.querySelectorAll('#posCategories [data-category]').forEach((item) => {
                    item.classList.toggle('btn-primary', item === button);
                    item.classList.toggle('btn-light', item !== button);
                });
                loadProducts();
            });

            warehouse.addEventListener('change', () => {
                if (cart.length && !confirm('Changing warehouse clears the current cart. Continue?')) {
                    return;
                }
                resetSale();
                loadProducts();
            });

            cartBox.addEventListener('click', (event) => {
                const remove = event.target.closest('[data-remove]');
                if (remove) {
                    cart.splice(Number(remove.dataset.remove), 1);
                    renderCart();
                    refreshTotals();
                    return;
                }

                const qtyButton = event.target.closest('[data-qty]');
                if (qtyButton) {
                    const index = Number(qtyButton.dataset.index);
                    const delta = Number(qtyButton.dataset.qty);
                    const item = cart[index];
                    if (!item) return;

                    const next = Number((item.qty + delta).toFixed(2));
                    if (next <= 0) {
                        cart.splice(index, 1);
                    } else if (next > item.stock) {
                        toast(`Only ${item.stock} available for ${item.name}.`, 'warning');
                    } else {
                        item.qty = next;
                    }

                    renderCart();
                    refreshTotals();
                }
            });

            cartBox.addEventListener('change', (event) => {
                if (!event.target.matches('[data-qty-input]')) return;
                const index = Number(event.target.dataset.qtyInput);
                const item = cart[index];
                if (!item) return;
                const value = Number(event.target.value) || 0;

                if (value <= 0) {
                    cart.splice(index, 1);
                } else if (value > item.stock) {
                    toast(`Only ${item.stock} available for ${item.name}.`, 'warning');
                    item.qty = item.stock;
                } else {
                    item.qty = value;
                }

                renderCart();
                refreshTotals();
            });

            [discountInput, discountType].forEach((element) => {
                element.addEventListener('input', refreshTotals);
                element.addEventListener('change', refreshTotals);
            });

            document.getElementById('clearCart').addEventListener('click', () => {
                if (cart.length && !confirm('Clear the current cart?')) return;
                resetSale();
            });
            document.getElementById('clearCartAlt').addEventListener('click', () => {
                if (cart.length && !confirm('Clear the current cart?')) return;
                resetSale();
            });

            checkoutButton.addEventListener('click', () => {
                if (!cart.length) return;
                const totals = calculateTotals();
                document.getElementById('paymentRows').innerHTML = '';
                paymentRows = [];
                addPaymentRow(null, totals.total.toFixed(2));
                refreshPayments();
                paymentModal.show();
            });

            document.getElementById('addPaymentRow').addEventListener('click', () => {
                addPaymentRow();
            });

            document.getElementById('completeSale').addEventListener('click', async function () {
                if (!cart.length) return;

                const totals = calculateTotals();
                const payments = [];
                document.querySelectorAll('.payment-row').forEach((row) => {
                    const amount = Number(row.querySelector('.payment-amount').value) || 0;
                    if (amount > 0) {
                        payments.push({
                            payment_method_id: Number(row.querySelector('.payment-method').value),
                            amount: amount,
                        });
                    }
                });

                if (!payments.length) {
                    toast('Enter a payment amount.', 'warning');
                    return;
                }

                const tendered = payments.reduce((sum, payment) => sum + payment.amount, 0);
                if (tendered < totals.total && !customerSelect.value) {
                    toast('Select a customer before selling on credit.', 'warning');
                    return;
                }

                const button = this;
                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing…';

                try {
                    const response = await fetch(app.dataset.checkoutUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            client_token: clientToken,
                            warehouse_id: Number(warehouse.value),
                            customer_id: customerSelect.value ? Number(customerSelect.value) : null,
                            discount_type: discountType.value,
                            discount_value: Number(discountInput.value) || 0,
                            items: cart.map((item) => ({
                                product_id: item.id,
                                quantity: item.qty,
                                unit_price: item.price,
                                discount_amount: 0,
                            })),
                            payments: payments,
                        }),
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        const message = data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Could not complete the sale.');
                        toast(message, 'danger');
                        return;
                    }

                    paymentModal.hide();
                    document.getElementById('successInvoice').textContent = data.invoice_no;
                    document.getElementById('successTotal').textContent = fmt(data.grand_total);
                    document.getElementById('successChange').textContent = data.change > 0 ? `Change: ${fmt(data.change)}` : '';
                    document.getElementById('successReceipt').href = `${data.receipt_url}?size=${@json(setting('receipt_size', '80'))}`;
                    document.getElementById('successInvoiceLink').href = data.invoice_url;
                    successModal.show();

                    window.open(`${data.receipt_url}?size=${@json(setting('receipt_size', '80'))}`, '_blank');

                    resetSale();
                    loadProducts();
                } catch (error) {
                    toast('A network error prevented the sale. Please retry.', 'danger');
                } finally {
                    button.disabled = false;
                    button.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Complete Sale';
                }
            });

            async function holdSale() {
                if (!cart.length) {
                    toast('Add items before holding the sale.', 'warning');
                    return;
                }

                try {
                    const response = await fetch(app.dataset.holdUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            warehouse_id: Number(warehouse.value),
                            customer_id: customerSelect.value ? Number(customerSelect.value) : null,
                            discount_type: discountType.value,
                            discount_value: Number(discountInput.value) || 0,
                            items: cart.map((item) => ({
                                product_id: item.id,
                                quantity: item.qty,
                                unit_price: item.price,
                                discount_amount: 0,
                            })),
                        }),
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        const message = data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Could not hold the sale.');
                        toast(message, 'danger');
                        return;
                    }

                    const list = document.getElementById('heldSalesList');
                    const empty = document.getElementById('noHeldSales');
                    if (empty) empty.remove();
                    list.insertAdjacentHTML('afterbegin', `
                        <div class="list-group-item d-flex justify-content-between align-items-center" data-held-id="${data.held_id}">
                            <div>
                                <div class="fw-semibold">${data.reference_no}</div>
                                <div class="text-secondary small">${cart.length} items · just now</div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-primary resume-held" data-id="${data.held_id}">Resume</button>
                                <button type="button" class="btn btn-sm btn-light text-danger delete-held" data-id="${data.held_id}"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                    `);

                    toast('Sale held. Resume it any time from Held Sales.');
                    resetSale();
                } catch (error) {
                    toast('Could not hold the sale.', 'danger');
                }
            }

            document.getElementById('holdSale').addEventListener('click', holdSale);
            document.getElementById('holdSaleAlt').addEventListener('click', holdSale);

            document.getElementById('heldSalesList').addEventListener('click', async (event) => {
                const resume = event.target.closest('.resume-held');
                const remove = event.target.closest('.delete-held');

                if (resume) {
                    try {
                        const response = await fetch(`/pos/held/${resume.dataset.id}`, { headers: { Accept: 'application/json' } });
                        const data = await response.json();

                        if (!response.ok) {
                            toast('Could not resume this sale.', 'danger');
                            return;
                        }

                        cart = data.items.map((item) => ({
                            id: item.id,
                            name: item.name,
                            sku: item.sku,
                            price: Number(item.price),
                            qty: Number(item.quantity),
                            tax_rate: Number(item.tax_rate || 0),
                            stock: Number(item.stock || 0),
                            unit: item.unit || '',
                            image: item.image,
                        }));

                        customerSelect.value = data.customer_id || '';
                        if (data.warehouse_id) warehouse.value = String(data.warehouse_id);
                        discountInput.value = data.discount_value || 0;
                        discountType.value = data.discount_type || 'fixed';
                        clientToken = makeToken();
                        renderCart();
                        refreshTotals();

                        await fetch(`/pos/held/${resume.dataset.id}`, {
                            method: 'DELETE',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                        });

                        resume.closest('[data-held-id]')?.remove();
                        bootstrap.Modal.getInstance(document.getElementById('heldSalesModal'))?.hide();
                        toast('Held sale resumed.');
                    } catch (error) {
                        toast('Could not resume this sale.', 'danger');
                    }
                }

                if (remove) {
                    if (!confirm('Delete this held sale?')) return;
                    try {
                        await fetch(`/pos/held/${remove.dataset.id}`, {
                            method: 'DELETE',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                        });
                        remove.closest('[data-held-id]')?.remove();
                        if (!document.querySelectorAll('#heldSalesList [data-held-id]').length) {
                            document.getElementById('heldSalesList').innerHTML = '<div class="text-center text-secondary py-4">No sales are on hold.</div>';
                        }
                    } catch (error) {
                        toast('Could not delete the held sale.', 'danger');
                    }
                }
            });

            document.getElementById('saveQuickCustomer').addEventListener('click', async function () {
                const button = this;
                const payload = {
                    name: document.getElementById('quickCustomerName').value.trim(),
                    phone: document.getElementById('quickCustomerPhone').value.trim(),
                    email: document.getElementById('quickCustomerEmail').value.trim(),
                };
                const errorBox = document.getElementById('quickCustomerError');
                errorBox.textContent = '';

                if (!payload.name) {
                    errorBox.textContent = 'Name is required.';
                    return;
                }

                button.disabled = true;

                try {
                    const response = await fetch(app.dataset.customerUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify(payload),
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        errorBox.textContent = data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Could not create customer.');
                        return;
                    }

                    const option = document.createElement('option');
                    option.value = data.id;
                    option.textContent = data.name + (data.phone ? ' — ' + data.phone : '');
                    customerSelect.appendChild(option);
                    customerSelect.value = data.id;

                    document.getElementById('quickCustomerName').value = '';
                    document.getElementById('quickCustomerPhone').value = '';
                    document.getElementById('quickCustomerEmail').value = '';
                    quickCustomerModal.hide();
                    refreshPayments();
                    toast('Customer added.');
                } catch (error) {
                    errorBox.textContent = 'Could not create customer.';
                } finally {
                    button.disabled = false;
                }
            });

            document.getElementById('newSaleButton').addEventListener('click', () => {
                successModal.hide();
                resetSale();
                loadProducts();
            });

            /* Keyboard shortcuts */
            document.addEventListener('keydown', (event) => {
                if (event.key === 'F2') {
                    event.preventDefault();
                    search.focus();
                }
                if (event.key === 'F4') {
                    event.preventDefault();
                    barcode.focus();
                }
                if (event.key === 'F8') {
                    event.preventDefault();
                    if (!checkoutButton.disabled) checkoutButton.click();
                }
                if (event.key === 'Escape' && document.activeElement === search) {
                    search.value = '';
                    loadProducts();
                }
            });

            /* Toast bridge */
            window.addEventListener('pos-toast', (event) => {
                window.posToast ? window.posToast(event.detail.message, event.detail.type) : console.log(event.detail.message);
            });

            loadProducts();
            renderCart();
            refreshTotals();
        });
    </script>
@endpush
