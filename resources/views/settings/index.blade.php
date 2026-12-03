@extends('layouts.app')
@section('title', 'Settings')

@php
    $flat = collect();
    foreach ($settings as $groupItems) {
        $flat = $flat->merge($groupItems);
    }
    $flat = $flat->keyBy('key');
    $val = fn (string $key, $default = '') => $flat[$key]->value ?? $default;
    $tab = request('tab', 'general');
@endphp

@section('content')
    <x-page-header title="Settings" subtitle="Company profile, invoicing, tax and POS preferences" />

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" data-loading>
        @csrf @method('PUT')

        <div class="row g-3">
            <div class="col-lg-3">
                <div class="card">
                    <div class="list-group list-group-flush" role="tablist">
                        @foreach ([
                            'general' => ['General', 'bi-building'],
                            'invoice' => ['Invoice', 'bi-receipt'],
                            'tax' => ['Tax', 'bi-percent'],
                            'pos' => ['POS & Receipt', 'bi-basket3'],
                            'notification' => ['Notifications', 'bi-bell'],
                            'security' => ['Security', 'bi-shield-lock'],
                        ] as $key => [$label, $icon])
                            <button type="button" class="list-group-item list-group-item-action d-flex align-items-center gap-2 {{ $tab === $key ? 'active' : '' }}"
                                    data-bs-toggle="list" data-bs-target="#tab-{{ $key }}" role="tab">
                                <i class="bi {{ $icon }}"></i> {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-body d-grid gap-2">
                        <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Save Settings</button>
                    </div>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="tab-content">
                    {{-- General --}}
                    <div class="tab-pane fade {{ $tab === 'general' ? 'show active' : '' }}" id="tab-general">
                        <div class="card">
                            <div class="card-header">Company &amp; Application</div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Company Name <span class="text-danger">*</span></label>
                                        <input type="text" name="company_name" value="{{ $val('company_name') }}" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Application Name <span class="text-danger">*</span></label>
                                        <input type="text" name="app_name" value="{{ $val('app_name', 'POS System') }}" class="form-control" required>
                                    </div>
                                    <div class="col-md-6"><label class="form-label">Company Email</label><input type="email" name="company_email" value="{{ $val('company_email') }}" class="form-control"></div>
                                    <div class="col-md-6"><label class="form-label">Company Phone</label><input type="text" name="company_phone" value="{{ $val('company_phone') }}" class="form-control"></div>
                                    <div class="col-md-6"><label class="form-label">Website</label><input type="text" name="company_website" value="{{ $val('company_website') }}" class="form-control"></div>
                                    <div class="col-md-6">
                                        <label class="form-label">Company Logo</label>
                                        <input type="file" name="company_logo" accept="image/*" class="form-control">
                                        @if ($val('company_logo'))
                                            <div class="form-text">Current: <a href="{{ asset('storage/'.$val('company_logo')) }}" target="_blank">View logo</a></div>
                                        @endif
                                    </div>
                                    <div class="col-12"><label class="form-label">Address</label><textarea name="company_address" rows="2" class="form-control">{{ $val('company_address') }}</textarea></div>
                                </div>
                            </div>
                        </div>

                        <div class="card mt-3">
                            <div class="card-header">Regional &amp; Currency</div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Currency <span class="text-danger">*</span></label>
                                        <select name="currency" class="form-select">
                                            @foreach (['BDT', 'USD', 'EUR', 'GBP', 'INR'] as $currency)
                                                <option value="{{ $currency }}" @selected($val('currency', 'BDT') === $currency)>{{ $currency }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Currency Symbol <span class="text-danger">*</span></label>
                                        <input type="text" name="currency_symbol" value="{{ $val('currency_symbol', '৳') }}" class="form-control" maxlength="5" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Symbol Position <span class="text-danger">*</span></label>
                                        <select name="currency_position" class="form-select">
                                            <option value="before" @selected($val('currency_position', 'before') === 'before')>Before amount</option>
                                            <option value="after" @selected($val('currency_position') === 'after')>After amount</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Timezone <span class="text-danger">*</span></label>
                                        <input type="text" name="timezone" value="{{ $val('timezone', 'Asia/Dhaka') }}" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Date Format <span class="text-danger">*</span></label>
                                        <input type="text" name="date_format" value="{{ $val('date_format', 'd M Y') }}" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Invoice --}}
                    <div class="tab-pane fade {{ $tab === 'invoice' ? 'show active' : '' }}" id="tab-invoice">
                        <div class="card">
                            <div class="card-header">Invoice &amp; Document</div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Invoice Prefix <span class="text-danger">*</span></label>
                                        <input type="text" name="invoice_prefix" value="{{ $val('invoice_prefix', 'INV') }}" class="form-control" maxlength="10" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Purchase Prefix <span class="text-danger">*</span></label>
                                        <input type="text" name="purchase_prefix" value="{{ $val('purchase_prefix', 'PUR') }}" class="form-control" maxlength="10" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Invoice Footer</label>
                                        <textarea name="invoice_footer" rows="2" class="form-control">{{ $val('invoice_footer') }}</textarea>
                                    </div>
                                </div>
                                <div class="alert alert-light border small mt-3 mb-0">
                                    <i class="bi bi-info-circle me-1"></i> Document numbers are generated automatically in the format <strong>PREFIX-YYMMDD-0001</strong>.
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tax --}}
                    <div class="tab-pane fade {{ $tab === 'tax' ? 'show active' : '' }}" id="tab-tax">
                        <div class="card">
                            <div class="card-header">Default Tax</div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Default Tax Rate (%) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0" max="100" name="tax_rate" value="{{ $val('tax_rate', '0') }}" class="form-control" required>
                                    </div>
                                </div>
                                <div class="form-text mt-2">Products may override this rate individually. Tax is computed on each sale line and stored with the invoice.</div>
                            </div>
                        </div>
                    </div>

                    {{-- POS --}}
                    <div class="tab-pane fade {{ $tab === 'pos' ? 'show active' : '' }}" id="tab-pos">
                        <div class="card">
                            <div class="card-header">POS Terminal &amp; Receipt</div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Receipt Width <span class="text-danger">*</span></label>
                                        <select name="receipt_size" class="form-select">
                                            <option value="58" @selected($val('receipt_size', '80') === '58')>58 mm (small thermal)</option>
                                            <option value="80" @selected($val('receipt_size', '80') === '80')>80 mm (standard thermal)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 d-flex flex-column justify-content-end gap-2">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch" name="receipt_show_logo" value="1" id="receiptLogo" @checked(filter_var($val('receipt_show_logo', '1'), FILTER_VALIDATE_BOOLEAN))>
                                            <label class="form-check-label" for="receiptLogo">Show company logo on receipts</label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch" name="pos_show_product_images" value="1" id="posImages" @checked(filter_var($val('pos_show_product_images', '1'), FILTER_VALIDATE_BOOLEAN))>
                                            <label class="form-check-label" for="posImages">Show product images in POS grid</label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch" name="pos_keyboard_shortcuts" value="1" id="posShortcuts" @checked(filter_var($val('pos_keyboard_shortcuts', '1'), FILTER_VALIDATE_BOOLEAN))>
                                            <label class="form-check-label" for="posShortcuts">Enable keyboard shortcuts (F2, F4, F8)</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Notifications --}}
                    <div class="tab-pane fade {{ $tab === 'notification' ? 'show active' : '' }}" id="tab-notification">
                        <div class="card">
                            <div class="card-header">Notifications</div>
                            <div class="card-body">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" name="low_stock_notify" value="1" id="lowStockNotify" @checked(filter_var($val('low_stock_notify', '1'), FILTER_VALIDATE_BOOLEAN))>
                                    <label class="form-check-label" for="lowStockNotify">Alert me when stock falls below the minimum level</label>
                                </div>
                                <div class="form-text mt-2">Low-stock alerts appear in the sidebar and dashboard.</div>
                            </div>
                        </div>
                    </div>

                    {{-- Security --}}
                    <div class="tab-pane fade {{ $tab === 'security' ? 'show active' : '' }}" id="tab-security">
                        <div class="card">
                            <div class="card-header">Session Security</div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Session Timeout (minutes) <span class="text-danger">*</span></label>
                                        <input type="number" min="5" max="1440" name="session_timeout" value="{{ $val('session_timeout', '120') }}" class="form-control" required>
                                        <div class="form-text">Inactive users are signed out after this period.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
