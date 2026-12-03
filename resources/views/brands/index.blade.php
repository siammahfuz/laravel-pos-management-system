@extends('layouts.app')
@section('title', 'Brands')

@section('content')
    <x-page-header title="Brands" subtitle="Track the manufacturers and labels you stock">
        <x-slot:actions>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createBrand"><i class="bi bi-plus-lg me-1"></i> Add Brand</button>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Brand name">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('brands.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Brand</th><th>Products</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($brands as $brand)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $brand->name }}</div>
                                <div class="text-secondary" style="font-size:.72rem;">{{ $brand->description ?: '—' }}</div>
                            </td>
                            <td><span class="badge badge-soft-primary">{{ $brand->products_count }}</span></td>
                            <td><x-status-badge :status="$brand->status" /></td>
                            <td>
                                <div class="table-actions">
                                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#editBrand{{ $brand->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('brands.destroy', $brand) }}" data-confirm="Delete {{ $brand->name }}?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-light text-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                                <div class="modal fade" id="editBrand{{ $brand->id }}" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <form method="POST" action="{{ route('brands.update', $brand) }}" class="modal-content border-0 rounded-4">
                                            @csrf @method('PUT')
                                            <div class="modal-header border-0"><h5 class="modal-title">Edit Brand</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body pt-0">
                                                <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" value="{{ $brand->name }}" class="form-control" required></div>
                                                <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control">{{ $brand->description }}</textarea></div>
                                                <div><label class="form-label">Status</label><select name="status" class="form-select"><option value="active" @selected($brand->status === 'active')>Active</option><option value="inactive" @selected($brand->status === 'inactive')>Inactive</option></select></div>
                                            </div>
                                            <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty-state icon="bi-award" title="No brands yet" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($brands->hasPages())<div class="card-body border-top">{{ $brands->links() }}</div>@endif
    </div>

    <div class="modal fade" id="createBrand" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('brands.store') }}" class="modal-content border-0 rounded-4">
                @csrf
                <div class="modal-header border-0"><h5 class="modal-title">Add Brand</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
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
