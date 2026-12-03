@extends('layouts.auth')
@section('title', 'Reset Password')

@section('content')
    <h2 class="fw-bold mb-1" style="font-size:1.5rem;">Choose a new password</h2>
    <p class="text-secondary mb-4">Use at least 8 characters with upper and lower case letters and a number.</p>

    <form method="POST" action="{{ route('password.update') }}" data-loading>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}"
                   class="form-control @error('email') is-invalid @enderror" required autofocus>
            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">New password</label>
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
            @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Confirm new password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2" data-loading-text="Updating...">
            <i class="bi bi-shield-check me-1"></i> Update Password
        </button>
    </form>
@endsection
