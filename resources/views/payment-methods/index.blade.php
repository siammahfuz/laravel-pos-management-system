@extends('layouts.app')
@section('title', 'Payment Methods')

@section('content')
    <x-page-header title="Payment Methods" subtitle="Cash, card, mobile banking and other payment options">
        <x-slot:actions>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createMethod"><i class="bi bi-plus-lg me-1"></i> Add Method</button>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Method</th><th>Code</th><th>Cash Drawer</th><th class="text-end">Used in Sales</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($methods as $method)
                        <tr>
                            <td class="fw-semibold">{{ $method->name }}</td>
                            <td><span class="badge badge-soft-secondary">{{ $method->code }}</span></td>
                            <td>
                                @if ($method->is_cash)
                                    <span class="badge badge-soft-success"><i class="bi bi-cash me-1"></i> Cash</span>
                                @else
                                    <span class="text-secondary small">Non-cash</span>
                                @endif
                            </td>
                            <td class="text-end">{{ number_format($method->sale_payments_count) }}</td>
                            <td><x-status-badge :status="$method->status" /></td>
                            <td>
                                <div class="table-actions">
                                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#editMethod{{ $method->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('payment-methods.destroy', $method) }}" data-confirm="Delete {{ $method->name }}?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-light text-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <div class="modal fade" id="editMethod{{ $method->id }}" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <form method="POST" action="{{ route('payment-methods.update', $method) }}" class="modal-content border-0 rounded-4">
                                    @csrf @method('PUT')
                                    <div class="modal-header border-0"><h5 class="modal-title">Edit Payment Method</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <div class="modal-body pt-0">
                                        <div class="mb-3">
                                            <label class="form-label">Name <span class="text-danger">*</span></label>
                                            <input type="text" name="name" value="{{ $method->name }}" class="form-control" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Code <span class="text-danger">*</span></label>
                                            <input type="text" name="code" value="{{ $method->code }}" class="form-control" required>
                                        </div>
                                        <div class="mb-3 form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch" name="is_cash" value="1" id="cash{{ $method->id }}" @checked($method->is_cash)>
                                            <label class="form-check-label" for="cash{{ $method->id }}">Affects cash register drawer</label>
                                        </div>
                                        <div>
                                            <label class="form-label">Status</label>
                                            <select name="status" class="form-select">
                                                <option value="active" @selected($method->status === 'active')>Active</option>
                                                <option value="inactive" @selected($method->status === 'inactive')>Inactive</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0">
                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                        <button class="btn btn-primary">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @empty
                        <tr><td colspan="6"><x-empty-state icon="bi-credit-card" title="No payment methods" message="Add cash, card and mobile banking options." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($methods->hasPages())<div class="card-body border-top">{{ $methods->links() }}</div>@endif
    </div>

    <div class="modal fade" id="createMethod" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('payment-methods.store') }}" class="modal-content border-0 rounded-4">
                @csrf
                <div class="modal-header border-0"><h5 class="modal-title">Add Payment Method</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body pt-0">
                    <div class="mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="Cash, Card, bKash…" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" value="{{ old('code') }}" class="form-control" placeholder="cash, card, bkash" required>
                    </div>
                    <div class="mb-3 form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_cash" value="1" id="newCash">
                        <label class="form-check-label" for="newCash">Affects cash register drawer</label>
                    </div>
                    <div>
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary">Create Method</button>
                </div>
            </form>
        </div>
    </div>
@endsection
