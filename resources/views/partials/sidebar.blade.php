@php
    $companyLogo = setting('company_logo');
    $companyName = setting('company_name', 'POS System');
@endphp

<aside class="sidebar">
    <a href="{{ route('dashboard') }}" class="brand">
        <span class="brand-logo">
            @if ($companyLogo)
                <img src="{{ asset('storage/'.$companyLogo) }}" alt="{{ $companyName }}" style="width:100%;height:100%;object-fit:cover;border-radius:12px;">
            @else
                <i class="bi bi-shop"></i>
            @endif
        </span>
        <span>
            <strong class="d-block lh-1">{{ \Illuminate\Support\Str::limit($companyName, 20) }}</strong>
            <small>Point of Sale</small>
        </span>
    </a>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Overview</div>
        <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2"></i> Dashboard
        </a>

        @can('pos.access')
            <a href="{{ route('pos.index') }}" class="sidebar-link {{ request()->routeIs('pos.*') ? 'active' : '' }}">
                <i class="bi bi-basket3"></i> POS Terminal
                <span class="badge bg-success-subtle text-success-emphasis ms-auto">Live</span>
            </a>
        @endcan

        @if (auth()->user()->canAny(['sales.view', 'purchases.view', 'pos.access']))
            <div class="nav-section-label">Transactions</div>
        @endif

        @can('sales.view')
            <a href="{{ route('sales.index') }}" class="sidebar-link {{ request()->routeIs('sales.index', 'sales.show', 'sales.invoice', 'sales.receipt') ? 'active' : '' }}">
                <i class="bi bi-receipt"></i> Sales
            </a>
            <a href="{{ route('sale-returns.index') }}" class="sidebar-link {{ request()->routeIs('sale-returns.*') ? 'active' : '' }}">
                <i class="bi bi-arrow-return-left"></i> Sales Returns
            </a>
        @endcan

        @can('purchases.view')
            <a href="{{ route('purchases.index') }}" class="sidebar-link {{ request()->routeIs('purchases.*') && !request()->routeIs('purchase-returns.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i> Purchases
            </a>
            <a href="{{ route('purchase-returns.index') }}" class="sidebar-link {{ request()->routeIs('purchase-returns.*') ? 'active' : '' }}">
                <i class="bi bi-arrow-return-right"></i> Purchase Returns
            </a>
        @endcan

        @if (auth()->user()->canAny(['products.view', 'inventory.view', 'warehouses.manage']))
            <div class="nav-section-label">Catalog &amp; Inventory</div>
        @endif

        @can('products.view')
            <a href="{{ route('products.index') }}" class="sidebar-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                <i class="bi bi-box"></i> Products
            </a>
        @endcan

        @if (auth()->user()->canAny(['categories.manage', 'brands.manage', 'units.manage', 'product-types.manage']))
            <a href="{{ route('categories.index') }}" class="sidebar-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="bi bi-tags"></i> Categories
            </a>
            <a href="{{ route('brands.index') }}" class="sidebar-link {{ request()->routeIs('brands.*') ? 'active' : '' }}">
                <i class="bi bi-award"></i> Brands
            </a>
            <a href="{{ route('units.index') }}" class="sidebar-link {{ request()->routeIs('units.*') ? 'active' : '' }}">
                <i class="bi bi-rulers"></i> Units
            </a>
            <a href="{{ route('product-types.index') }}" class="sidebar-link {{ request()->routeIs('product-types.*') ? 'active' : '' }}">
                <i class="bi bi-diagram-3"></i> Product Types
            </a>
        @endif

        @can('inventory.view')
            <a href="{{ route('inventory.index') }}" class="sidebar-link {{ request()->routeIs('inventory.index', 'inventory.movements') ? 'active' : '' }}">
                <i class="bi bi-stack"></i> Stock Overview
                @if (($lowStock ?? 0) > 0)
                    <span class="sidebar-badge">{{ $lowStock }}</span>
                @endif
            </a>
            <a href="{{ route('inventory.adjust.form') }}" class="sidebar-link {{ request()->routeIs('inventory.adjust*') ? 'active' : '' }}">
                <i class="bi bi-sliders"></i> Stock Adjustment
            </a>
            <a href="{{ route('stock-transfers.index') }}" class="sidebar-link {{ request()->routeIs('stock-transfers.*') ? 'active' : '' }}">
                <i class="bi bi-arrow-left-right"></i> Stock Transfers
            </a>
        @endcan

        @can('warehouses.manage')
            <a href="{{ route('warehouses.index') }}" class="sidebar-link {{ request()->routeIs('warehouses.*') ? 'active' : '' }}">
                <i class="bi bi-buildings"></i> Warehouses
            </a>
        @endcan

        @if (auth()->user()->canAny(['customers.view', 'suppliers.view']))
            <div class="nav-section-label">People</div>
        @endif

        @can('customers.view')
            <a href="{{ route('customers.index') }}" class="sidebar-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i> Customers
            </a>
        @endcan

        @can('suppliers.view')
            <a href="{{ route('suppliers.index') }}" class="sidebar-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                <i class="bi bi-truck"></i> Suppliers
            </a>
        @endcan

        @if (auth()->user()->canAny(['expenses.view', 'incomes.view', 'cash-register.view']))
            <div class="nav-section-label">Finance</div>
        @endif

        @can('expenses.view')
            <a href="{{ route('expenses.index') }}" class="sidebar-link {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                <i class="bi bi-wallet2"></i> Expenses
            </a>
        @endcan

        @can('expense-categories.manage')
            <a href="{{ route('expense-categories.index') }}" class="sidebar-link {{ request()->routeIs('expense-categories.*') ? 'active' : '' }}">
                <i class="bi bi-folder2-open"></i> Expense Categories
            </a>
        @endcan

        @can('incomes.view')
            <a href="{{ route('incomes.index') }}" class="sidebar-link {{ request()->routeIs('incomes.*') ? 'active' : '' }}">
                <i class="bi bi-cash-stack"></i> Other Income
            </a>
        @endcan

        @can('cash-register.view')
            <a href="{{ route('cash-registers.index') }}" class="sidebar-link {{ request()->routeIs('cash-registers.*') ? 'active' : '' }}">
                <i class="bi bi-cash-coin"></i> Cash Register
                @if ($openRegister ?? false)
                    <span class="badge bg-info-subtle text-info-emphasis ms-auto">Open</span>
                @endif
            </a>
        @endcan

        @can('reports.view')
            <div class="nav-section-label">Insights</div>
            <a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <i class="bi bi-graph-up-arrow"></i> Reports &amp; Analytics
            </a>
        @endcan

        @if (auth()->user()->canAny(['users.view', 'settings.manage', 'activity-logs.view']))
            <div class="nav-section-label">Administration</div>
        @endif

        @can('users.view')
            <a href="{{ route('users.index') }}" class="sidebar-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="bi bi-person-gear"></i> Users
            </a>
        @endcan

        @can('roles.view')
            <a href="{{ route('roles.index') }}" class="sidebar-link {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                <i class="bi bi-shield-lock"></i> Roles &amp; Permissions
            </a>
        @endcan

        @can('payment-methods.manage')
            <a href="{{ route('payment-methods.index') }}" class="sidebar-link {{ request()->routeIs('payment-methods.*') ? 'active' : '' }}">
                <i class="bi bi-credit-card"></i> Payment Methods
            </a>
        @endcan

        @can('settings.manage')
            <a href="{{ route('settings.index') }}" class="sidebar-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                <i class="bi bi-gear"></i> Settings
            </a>
        @endcan

        @can('activity-logs.view')
            <a href="{{ route('activity-logs.index') }}" class="sidebar-link {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i> Activity Logs
            </a>
        @endcan

        <div class="nav-section-label">Account</div>
        <a href="{{ route('profile.edit') }}" class="sidebar-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
            <i class="bi bi-person-circle"></i> My Profile
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sidebar-link border-0 bg-transparent w-100 text-start">
                <i class="bi bi-box-arrow-right"></i> Sign Out
            </button>
        </form>
    </nav>
</aside>
