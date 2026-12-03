@extends('layouts.auth')
@section('title', 'Sign In')

@section('content')
    <h2 class="fw-bold mb-1" style="font-size:1.5rem;">Welcome back</h2>
    <p class="text-secondary mb-4">Sign in to your workspace to continue.</p>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" data-loading>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input id="email" type="email" name="email" value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror"
                       placeholder="you@company.com" required autofocus autocomplete="username">
            </div>
            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label for="password" class="form-label">Password</label>
                <a href="{{ route('password.request') }}" class="small fw-semibold">Forgot password?</a>
            </div>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                       placeholder="••••••••" required autocomplete="current-password">
                <button class="btn btn-light border" type="button" onclick="const p=document.getElementById('password');p.type=p.type==='password'?'text':'password';this.querySelector('i').classList.toggle('bi-eye');this.querySelector('i').classList.toggle('bi-eye-slash');" tabindex="-1">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember" {{ old('remember') ? 'checked' : '' }}>
            <label class="form-check-label small" for="remember">Keep me signed in on this device</label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2" data-loading-text="Signing in...">
            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
        </button>
    </form>

    @if (app()->isLocal())
        <div class="alert alert-info mt-4 small mb-0">
            <div class="fw-semibold mb-1"><i class="bi bi-info-circle me-1"></i> Default credentials (local only)</div>
            <div>Admin: <code>admin@pos.test</code> / <code>Admin@12345</code></div>
            <div class="mt-1 text-secondary">Change these immediately in production.</div>
        </div>
    @endif

    <p class="text-center text-secondary small mt-4 mb-0">
        Need access? Contact your system administrator.
    </p>
@endsection
