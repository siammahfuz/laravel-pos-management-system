@extends('layouts.app')
@section('title', 'Product Types')

@section('content')
    <x-page-header title="Product Types" subtitle="Classify products as goods, services or custom types">
        <x-slot:actions>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createType"><i class="bi bi-plus-lg me-1"></i> Add Type</button>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Type name">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select"><option value="">All</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('product-types.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Type</th><th>Description</th><th>Products</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($types as $type)
                        <tr>
                            <td class="fw-semibold">{{ $type->name }}</td>
                            <td class="text-secondary">{{ $type->description ?: '—' }}</td>
                            <td><span class="badge badge-soft-primary">{{ $type->products_count }}</span></td>
                            <td><x-status-badge :status="$type->status" /></td>
                            <td>
                                <div class="table-actions">
                                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#editType{{ $type->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('product-types.destroy', $type) }}" data-confirm="Delete {{ $type->name }}?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-light text-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                                <div class="modal fade" id="editType{{ $type->id }}" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <form method="POST" action="{{ route('product-types.update', $type) }}" class="modal-content border-0 rounded-4">
                                            @csrf @method('PUT')
                                            <div class="modal-header border-0"><h5 class="modal-title">Edit Product Type</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body pt-0">
                                                <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" value="{{ $type->name }}" class="form-control" required></div>
                                                <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control">{{ $type->description }}</textarea></div>
                                                <div><label class="form-label">Status</label><select name="status" class="form-select"><option value="active" @selected($type->status === 'active')>Active</option><option value="inactive" @selected($type->status === 'inactive')>Inactive</option></select></div>
                                            </div>
                                            <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty-state icon="bi-diagram-3" title="No product types yet" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($types->hasPages())<div class="card-body border-top">{{ $types->links() }}</div>@endif
    </div>

    <div class="modal fade" id="createType" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('product-types.store') }}" class="modal-content border-0 rounded-4">
                @csrf
                <div class="modal-header border-0"><h5 class="modal-title">Add Product Type</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body pt-0">
                    <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
                    <div><label class="form-label">Status</label><select name="status" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                </div>
                <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create</button></div>
            </form>
        </div>
    </div>
@endsection
