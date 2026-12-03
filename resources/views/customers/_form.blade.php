@props(['customer' => null])

<form method="POST" action="{{ $customer ? route('customers.update', $customer) : route('customers.store') }}" data-loading>
    @csrf
    @if ($customer) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Customer Information</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $customer?->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" value="{{ old('phone', $customer?->phone) }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" value="{{ old('email', $customer?->email) }}" class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Type <span class="text-danger">*</span></label>
                            <select name="customer_type" class="form-select" required>
                                <option value="retail" @selected(old('customer_type', $customer?->customer_type ?? 'retail') === 'retail')>Retail</option>
                                <option value="wholesale" @selected(old('customer_type', $customer?->customer_type) === 'wholesale')>Wholesale</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="active" @selected(old('status', $customer?->status ?? 'active') === 'active')>Active</option>
                                <option value="inactive" @selected(old('status', $customer?->status) === 'inactive')>Inactive</option>
                            </select>
                        </div>
                        @unless ($customer)
                            <div class="col-md-4">
                                <label class="form-label">Opening Balance</label>
                                <div class="input-group"><span class="input-group-text">{{ currency_symbol() }}</span><input type="number" step="0.01" min="0" name="opening_balance" value="{{ old('opening_balance', 0) }}" class="form-control"></div>
                            </div>
                        @endunless
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" rows="2" class="form-control">{{ old('address', $customer?->address) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $customer?->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button class="btn btn-primary btn-lg"><i class="bi bi-check2 me-1"></i> {{ $customer ? 'Update Customer' : 'Create Customer' }}</button>
                    <a href="{{ route('customers.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
