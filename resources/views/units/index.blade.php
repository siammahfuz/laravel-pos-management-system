@extends('layouts.app')
@section('title', 'Units')

@section('content')
    <x-page-header title="Units of Measure" subtitle="Define how products are counted and sold">
        <x-slot:actions>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUnit"><i class="bi bi-plus-lg me-1"></i> Add Unit</button>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Unit name or short code">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select"><option value="">All</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('units.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Unit</th><th>Short Code</th><th>Products</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($units as $unit)
                        <tr>
                            <td class="fw-semibold">{{ $unit->name }}</td>
                            <td><span class="badge badge-soft-secondary">{{ $unit->short_name }}</span></td>
                            <td>{{ $unit->products_count }}</td>
                            <td><x-status-badge :status="$unit->status" /></td>
                            <td>
                                <div class="table-actions">
                                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#editUnit{{ $unit->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('units.destroy', $unit) }}" data-confirm="Delete {{ $unit->name }}?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-light text-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                                <div class="modal fade" id="editUnit{{ $unit->id }}" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <form method="POST" action="{{ route('units.update', $unit) }}" class="modal-content border-0 rounded-4">
                                            @csrf @method('PUT')
                                            <div class="modal-header border-0"><h5 class="modal-title">Edit Unit</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body pt-0">
                                                <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" value="{{ $unit->name }}" class="form-control" required></div>
                                                <div class="mb-3"><label class="form-label">Short Code</label><input type="text" name="short_name" value="{{ $unit->short_name }}" class="form-control" required></div>
                                                <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control">{{ $unit->description }}</textarea></div>
                                                <div><label class="form-label">Status</label><select name="status" class="form-select"><option value="active" @selected($unit->status === 'active')>Active</option><option value="inactive" @selected($unit->status === 'inactive')>Inactive</option></select></div>
                                            </div>
                                            <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty-state icon="bi-rulers" title="No units defined" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($units->hasPages())<div class="card-body border-top">{{ $units->links() }}</div>@endif
    </div>

    <div class="modal fade" id="createUnit" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('units.store') }}" class="modal-content border-0 rounded-4">
                @csrf
                <div class="modal-header border-0"><h5 class="modal-title">Add Unit</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body pt-0">
                    <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Short Code</label><input type="text" name="short_name" class="form-control" placeholder="pcs" required></div>
                    <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
                    <div><label class="form-label">Status</label><select name="status" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                </div>
                <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create</button></div>
            </form>
        </div>
    </div>
@endsection
