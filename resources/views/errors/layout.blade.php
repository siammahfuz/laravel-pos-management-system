<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Error') · {{ setting('app_name', 'POS System') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="min-vh-100 d-flex align-items-center justify-content-center p-3">
        <div class="card border-0 shadow-lg text-center" style="max-width:480px;width:100%;">
            <div class="card-body p-5">
                <div class="stat-icon soft-danger mx-auto mb-3" style="width:64px;height:64px;font-size:1.6rem;">
                    <i class="bi @yield('icon', 'bi-exclamation-triangle')"></i>
                </div>
                <div class="display-5 fw-bold">@yield('code', 'Error')</div>
                <h1 class="h4 mt-2">@yield('heading', 'Something went wrong')</h1>
                <p class="text-secondary">@yield('message', 'Please try again or contact your administrator.')</p>
                <a href="{{ url('/') }}" class="btn btn-primary mt-2"><i class="bi bi-house me-1"></i> Back to Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>
