<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'Professional Point of Sale and Inventory Management System')">
    <title>@yield('title', 'Dashboard') · {{ setting('app_name', config('app.name')) }}</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='22' fill='%234f46e5'/%3E%3Ctext x='50' y='68' font-size='52' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'%3E%24%3C/text%3E%3C/svg%3E">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body data-currency="{{ currency_symbol() }}" data-currency-position="{{ setting('currency_position', 'before') }}">
    <div class="sidebar-backdrop" data-sidebar-backdrop></div>

    @include('partials.sidebar')

    <div class="main-wrapper">
        @include('partials.topbar')

        <main class="content">
            @include('partials.flash')

            @yield('content')
        </main>

        <footer class="px-4 py-3 border-top d-flex flex-wrap justify-content-between gap-2 small text-secondary no-print" style="border-color: var(--pos-border) !important;">
            <span>&copy; {{ date('Y') }} {{ setting('company_name', 'POS System') }}. All rights reserved.</span>
            <span>{{ setting('app_name', 'POS System') }} v1.0</span>
        </footer>
    </div>

    @include('partials.toasts')

    @stack('modals')
    @stack('scripts')
</body>
</html>
