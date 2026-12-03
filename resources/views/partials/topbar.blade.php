<header class="topbar">
    <button class="btn btn-light btn-icon d-lg-none" type="button" data-sidebar-toggle aria-label="Toggle menu">
        <i class="bi bi-list"></i>
    </button>

    <form action="{{ route('global.search') }}" method="GET" class="search-box d-none d-md-block">
        <div class="input-group">
            <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control border-start-0 ps-0" placeholder="Search products, invoices, customers...">
        </div>
    </form>

    <div class="ms-auto d-flex align-items-center gap-2">
        @can('pos.access')
            <a href="{{ route('pos.index') }}" class="btn btn-primary d-none d-sm-inline-flex align-items-center gap-2">
                <i class="bi bi-basket3"></i> New Sale
            </a>
        @endcan

        @if (($lowStock ?? 0) > 0)
            <a href="{{ route('inventory.index', ['stock' => 'low']) }}" class="btn btn-light btn-icon position-relative" data-bs-toggle="tooltip" title="{{ $lowStock }} low-stock products">
                <i class="bi bi-exclamation-triangle text-warning"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $lowStock }}</span>
            </a>
        @endif

        <button type="button" class="btn btn-light btn-icon" data-theme-toggle aria-label="Toggle dark mode">
            <i class="bi bi-moon-stars" data-theme-icon></i>
        </button>

        <div class="dropdown">
            <button class="btn btn-light d-flex align-items-center gap-2 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="avatar avatar-sm">
                <span class="d-none d-md-block text-start lh-sm">
                    <span class="d-block fw-semibold small">{{ \Illuminate\Support\Str::limit(auth()->user()->name, 18) }}</span>
                    <span class="d-block text-secondary" style="font-size:.7rem;">{{ auth()->user()->primaryRole() }}</span>
                </span>
                <i class="bi bi-chevron-down small text-secondary"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>My Profile</a></li>
                @can('settings.manage')
                    <li><a class="dropdown-item" href="{{ route('settings.index') }}"><i class="bi bi-gear me-2"></i>Settings</a></li>
                @endcan
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
