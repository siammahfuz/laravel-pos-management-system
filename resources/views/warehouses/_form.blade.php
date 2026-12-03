@props(['warehouse' => null])

<form method="POST" action="{{ $warehouse ? route('warehouses.update', $warehouse) : route('warehouses.store') }}" data-loading>
    @csrf
    @if ($warehouse) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Warehouse Information</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $warehouse?->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Code <span class="text-danger">*</span></label>
                            <input type="text" name="code" value="{{ old('code', $warehouse?->code) }}" class="form-control @error('code') is-invalid @enderror" placeholder="WH-01" required>
                            @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" value="{{ old('phone', $warehouse?->phone) }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" value="{{ old('email', $warehouse?->email) }}" class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" rows="3" class="form-control">{{ old('address', $warehouse?->address) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="active" @selected(old('status', $warehouse?->status ?? 'active') === 'active')>Active</option>
                                <option value="inactive" @selected(old('status', $warehouse?->status) === 'inactive')>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_default" name="is_default" value="1" @checked(old('is_default', $warehouse?->is_default))>
                                <label class="form-check-label" for="is_default">Set as default warehouse</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button class="btn btn-primary btn-lg"><i class="bi bi-check2 me-1"></i> {{ $warehouse ? 'Update Warehouse' : 'Create Warehouse' }}</button>
                    <a href="{{ route('warehouses.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
