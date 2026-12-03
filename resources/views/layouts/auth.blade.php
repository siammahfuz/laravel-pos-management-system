<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') · {{ setting('app_name', config('app.name')) }}</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='22' fill='%234f46e5'/%3E%3Ctext x='50' y='68' font-size='52' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'%3E%24%3C/text%3E%3C/svg%3E">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="auth-page">
        <section class="auth-hero">
            <div class="d-flex align-items-center gap-2 position-relative z-1">
                <span class="brand-logo d-grid" style="width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,#6366f1,#8b5cf6);place-items:center;">
                    <i class="bi bi-shop fs-5"></i>
                </span>
                <span>
                    <strong class="d-block">{{ setting('company_name', 'POS System') }}</strong>
                    <small class="text-white-50">Sales &amp; Inventory Platform</small>
                </span>
            </div>

            <div class="hero-content">
                <span class="badge rounded-pill bg-white bg-opacity-10 border border-white border-opacity-10 px-3 py-2 mb-3">
                    <i class="bi bi-stars me-1"></i> Built for modern retail
                </span>
                <h1>Run your entire store from one powerful dashboard.</h1>
                <p class="text-white-50 mt-3 mb-0">Lightning-fast checkout, real-time inventory, purchasing, customer ledgers and insightful reports — all in one place.</p>

                <div class="auth-feature">
                    <i class="bi bi-lightning-charge"></i>
                    <div><strong>Fast POS</strong><div class="text-white-50 small">Keyboard and barcode-ready checkout with split payments.</div></div>
                </div>
                <div class="auth-feature">
                    <i class="bi bi-boxes"></i>
                    <div><strong>Accurate inventory</strong><div class="text-white-50 small">Multi-warehouse stock with full movement history.</div></div>
                </div>
                <div class="auth-feature">
                    <i class="bi bi-graph-up-arrow"></i>
                    <div><strong>Clear insights</strong><div class="text-white-50 small">Profit, tax, dues and cash register reports at a glance.</div></div>
                </div>
            </div>

            <div class="text-white-50 small position-relative z-1">&copy; {{ date('Y') }} {{ setting('company_name', 'POS System') }}</div>
        </section>

        <section class="auth-form-wrap">
            <div class="auth-card">
                <div class="auth-brand">
                    <span class="logo"><i class="bi bi-lightning-charge-fill"></i></span>
                    <span>{{ setting('app_name', 'POS System') }}</span>
                </div>

                @yield('content')
            </div>
        </section>
    </div>
</body>
</html>
