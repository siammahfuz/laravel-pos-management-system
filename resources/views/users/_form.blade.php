@props(['user' => null])

<form method="POST" action="{{ $user ? route('users.update', $user) : route('users.store') }}" enctype="multipart/form-data" data-loading>
    @csrf
    @if ($user) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">Account Information</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $user?->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" value="{{ old('username', $user?->username) }}" class="form-control @error('username') is-invalid @enderror" placeholder="Optional login handle">
                            @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" value="{{ old('email', $user?->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" value="{{ old('phone', $user?->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select name="role" class="form-select @error('role') is-invalid @enderror" required>
                                <option value="">Select role</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}" @selected(old('role', $user?->getRoleNames()->first()) === $role->name)>{{ $role->name }}</option>
                                @endforeach
                            </select>
                            @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="active" @selected(old('status', $user?->status ?? 'active') === 'active')>Active</option>
                                <option value="inactive" @selected(old('status', $user?->status) === 'inactive')>Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">{{ $user ? 'Reset Password' : 'Password' }}</div>
                <div class="card-body">
                    @if ($user)
                        <div class="alert alert-light border small mb-3"><i class="bi bi-info-circle me-1"></i> Leave blank to keep the current password.</div>
                    @endif
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Password @unless ($user)<span class="text-danger">*</span>@endunless</label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" @required(! $user)>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Confirm Password @unless ($user)<span class="text-danger">*</span>@endunless</label>
                            <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" @required(! $user)>
                        </div>
                    </div>
                    <div class="form-text mt-2">Minimum 8 characters with upper and lower case letters and at least one number.</div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">Profile Photo</div>
                <div class="card-body text-center">
                    <img src="{{ $user?->avatar_url ?? 'https://ui-avatars.com/api/?name=New&background=4f46e5&color=fff&size=128' }}" alt="Avatar" width="96" height="96" class="rounded-circle mb-3" style="object-fit:cover;">
                    <input type="file" name="avatar" accept="image/*" class="form-control @error('avatar') is-invalid @enderror">
                    @error('avatar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">JPG, PNG or WebP up to 2MB.</div>
                </div>
            </div>

            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button class="btn btn-primary btn-lg"><i class="bi bi-check2 me-1"></i> {{ $user ? 'Update User' : 'Create User' }}</button>
                    <a href="{{ route('users.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
