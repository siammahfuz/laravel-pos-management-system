@extends('layouts.app')
@section('title', 'Add Income')

@section('content')
    <x-page-header title="Add Other Income" subtitle="Record revenue that is not a product sale" :breadcrumbs="['Other Income' => route('incomes.index'), 'Create' => '#']" />

    <form method="POST" action="{{ route('incomes.store') }}" data-loading>
        @csrf
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header">Income Information</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label">Source <span class="text-danger">*</span></label>
                                <input type="text" name="source" value="{{ old('source') }}" class="form-control @error('source') is-invalid @enderror" placeholder="Service charge, scrap sale, interest…" required>
                                @error('source')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Amount <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">{{ currency_symbol() }}</span>
                                    <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" class="form-control @error('amount') is-invalid @enderror" required>
                                </div>
                                @error('amount')<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Warehouse</label>
                                <select name="warehouse_id" class="form-select">
                                    <option value="">None</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" @selected(old('warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Payment Method</label>
                                <select name="payment_method_id" class="form-select">
                                    <option value="">None / no cash movement</option>
                                    @foreach ($paymentMethods as $method)
                                        <option value="{{ $method->id }}" @selected(old('payment_method_id') == $method->id)>{{ $method->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Date</label>
                                <input type="date" name="income_date" value="{{ old('income_date', now()->format('Y-m-d')) }}" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Note</label>
                                <textarea name="note" rows="3" class="form-control">{{ old('note') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card mb-3">
                    <div class="card-body d-grid gap-2">
                        <button class="btn btn-primary btn-lg"><i class="bi bi-check2 me-1"></i> Save Income</button>
                        <a href="{{ route('incomes.index') }}" class="btn btn-light">Cancel</a>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body small text-secondary">
                        <i class="bi bi-info-circle me-1"></i>
                        If a cash payment method is selected and you have an open cash register, the amount is automatically added to your drawer.
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
