@extends('layouts.app')
@section('title', 'My Profile')

@section('content')
    <x-page-header title="My Profile" subtitle="Manage your personal information and password" />

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center">
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="rounded-circle mb-3" style="width:110px;height:110px;object-fit:cover;">
                    <h2 class="h5 mb-1">{{ $user->name }}</h2>
                    <div class="text-secondary small">{{ $user->email }}</div>
                    <div class="mt-2">
                        @foreach ($user->roles as $role)
                            <span class="badge badge-soft-primary">{{ $role->name }}</span>
                        @endforeach
                    </div>
                    <hr>
                    <table class="table table-sm mb-0 text-start">
                        <tr><td class="text-secondary">Username</td><td class="text-end">{{ $user->username ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Phone</td><td class="text-end">{{ $user->phone ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Last Login</td><td class="text-end">{{ $user->last_login_at?->format('d M Y H:i') ?? '—' }}</td></tr>
                        <tr><td class="text-secondary">Member Since</td><td class="text-end">{{ $user->created_at?->format('d M Y') }}</td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">Profile Information</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" data-loading>
                        @csrf @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Avatar</label>
                                <input type="file" name="avatar" accept="image/*" class="form-control">
                            </div>
                        </div>
                        <button class="btn btn-primary mt-3"><i class="bi bi-check2 me-1"></i> Save Profile</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Change Password</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.password') }}" data-loading>
                        @csrf @method('PUT')
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Current Password <span class="text-danger">*</span></label>
                                <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                                @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">New Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                                <input type="password" name="password_confirmation" class="form-control" required>
                            </div>
                        </div>
                        <div class="form-text mt-2">Minimum 8 characters with upper and lower case letters and at least one number.</div>
                        <button class="btn btn-primary mt-3"><i class="bi bi-shield-lock me-1"></i> Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
