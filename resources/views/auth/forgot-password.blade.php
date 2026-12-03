@extends('layouts.auth')
@section('title', 'Forgot Password')

@section('content')
    <h2 class="fw-bold mb-1" style="font-size:1.5rem;">Reset your password</h2>
    <p class="text-secondary mb-4">Enter your email and we will send you a secure reset link.</p>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" data-loading>
        @csrf

        <div class="mb-4">
            <label for="email" class="form-label">Email address</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input id="email" type="email" name="email" value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror" placeholder="you@company.com" required autofocus>
            </div>
            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2" data-loading-text="Sending...">
            <i class="bi bi-send me-1"></i> Send Reset Link
        </button>
    </form>

    <p class="text-center small mt-4 mb-0">
        <a href="{{ route('login') }}" class="fw-semibold"><i class="bi bi-arrow-left me-1"></i>Back to sign in</a>
    </p>
@endsection
