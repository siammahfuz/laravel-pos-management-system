@props(['expense' => null])

<form method="POST" action="{{ $expense ? route('expenses.update', $expense) : route('expenses.store') }}" enctype="multipart/form-data" data-loading>
    @csrf
    @if ($expense) @method('PUT') @endif
    @unless ($expense)
        <input type="hidden" name="client_token" value="{{ \Illuminate\Support\Str::random(40) }}">
    @endunless

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Expense Information</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="expense_category_id" class="form-select" required>
                                <option value="">Select category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('expense_category_id', $expense?->expense_category_id) == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Amount <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">{{ currency_symbol() }}</span>
                                <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount', $expense?->amount) }}" class="form-control @error('amount') is-invalid @enderror" required>
                                @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Warehouse</label>
                            <select name="warehouse_id" class="form-select">
                                <option value="">None</option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" @selected(old('warehouse_id', $expense?->warehouse_id) == $warehouse->id)>{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Payment Method</label>
                            <select name="payment_method_id" class="form-select">
                                <option value="">Not paid / no cash movement</option>
                                @foreach ($paymentMethods as $method)
                                    <option value="{{ $method->id }}" @selected(old('payment_method_id', $expense?->payment_method_id) == $method->id)>{{ $method->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date</label>
                            <input type="date" name="expense_date" value="{{ old('expense_date', $expense?->expense_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Reference</label>
                            <input type="text" name="reference" value="{{ old('reference', $expense?->reference) }}" class="form-control" placeholder="Bill / voucher number">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Note</label>
                            <textarea name="note" rows="3" class="form-control">{{ old('note', $expense?->note) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Attachment <span class="text-secondary">(JPG, PNG or PDF, max 4MB)</span></label>
                            <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="form-control">
                            @if ($expense?->attachment)
                                <div class="form-text">Current file: <a href="{{ asset('storage/'.$expense->attachment) }}" target="_blank">View attachment</a></div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button class="btn btn-primary btn-lg"><i class="bi bi-check2 me-1"></i> {{ $expense ? 'Update Expense' : 'Save Expense' }}</button>
                    <a href="{{ route('expenses.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
