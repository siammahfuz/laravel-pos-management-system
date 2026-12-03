@props(['supplier' => null])

<form method="POST" action="{{ $supplier ? route('suppliers.update', $supplier) : route('suppliers.store') }}" data-loading>
    @csrf
    @if ($supplier) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Supplier Information</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Contact Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $supplier?->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Company Name</label>
                            <input type="text" name="company_name" value="{{ old('company_name', $supplier?->company_name) }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" value="{{ old('phone', $supplier?->phone) }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" value="{{ old('email', $supplier?->email) }}" class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="active" @selected(old('status', $supplier?->status ?? 'active') === 'active')>Active</option>
                                <option value="inactive" @selected(old('status', $supplier?->status) === 'inactive')>Inactive</option>
                            </select>
                        </div>
                        @unless ($supplier)
                            <div class="col-md-6">
                                <label class="form-label">Opening Balance</label>
                                <div class="input-group"><span class="input-group-text">{{ currency_symbol() }}</span><input type="number" step="0.01" min="0" name="opening_balance" value="{{ old('opening_balance', 0) }}" class="form-control"></div>
                            </div>
                        @endunless
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" rows="2" class="form-control">{{ old('address', $supplier?->address) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $supplier?->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button class="btn btn-primary btn-lg"><i class="bi bi-check2 me-1"></i> {{ $supplier ? 'Update Supplier' : 'Create Supplier' }}</button>
                    <a href="{{ route('suppliers.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
