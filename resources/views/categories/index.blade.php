@extends('layouts.app')
@section('title', 'Categories')

@section('content')
    <x-page-header title="Categories" subtitle="Organise products into categories and subcategories">
        <x-slot:actions>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createCategory"><i class="bi bi-plus-lg me-1"></i> Add Category</button>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Category name">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select">
                        <option value="">All</option>
                        <option value="parent" @selected(request('type') === 'parent')>Parent categories</option>
                        <option value="child" @selected(request('type') === 'child')>Subcategories</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('categories.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Category</th><th>Parent</th><th>Products</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($category->image)
                                        <img src="{{ asset('storage/'.$category->image) }}" alt="" class="rounded-2" style="width:34px;height:34px;object-fit:cover;">
                                    @else
                                        <span class="soft-primary rounded-2 d-grid" style="width:34px;height:34px;place-items:center;"><i class="bi bi-tag"></i></span>
                                    @endif
                                    <div>
                                        <div class="fw-semibold">{{ $category->name }}</div>
                                        <div class="text-secondary" style="font-size:.72rem;">{{ $category->description ? \Illuminate\Support\Str::limit($category->description, 45) : 'No description' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $category->parent?->name ?? '—' }}</td>
                            <td><span class="badge badge-soft-primary">{{ $category->products_count }}</span></td>
                            <td><x-status-badge :status="$category->status" /></td>
                            <td>
                                <div class="table-actions">
                                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#editCategory{{ $category->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('categories.destroy', $category) }}" data-confirm="Delete {{ $category->name }}?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-light text-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>

                                <div class="modal fade" id="editCategory{{ $category->id }}" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <form method="POST" action="{{ route('categories.update', $category) }}" enctype="multipart/form-data" class="modal-content border-0 rounded-4">
                                            @csrf @method('PUT')
                                            <div class="modal-header border-0"><h5 class="modal-title">Edit Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body pt-0">
                                                @include('categories._fields', ['category' => $category, 'parents' => $parents])
                                            </div>
                                            <div class="modal-footer border-0">
                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                                <button class="btn btn-primary">Save Changes</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty-state icon="bi-tags" title="No categories found" message="Create a category to organise your products." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($categories->hasPages())<div class="card-body border-top">{{ $categories->links() }}</div>@endif
    </div>

    <div class="modal fade" id="createCategory" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('categories.store') }}" enctype="multipart/form-data" class="modal-content border-0 rounded-4">
                @csrf
                <div class="modal-header border-0"><h5 class="modal-title">Add Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body pt-0">
                    @include('categories._fields', ['category' => null, 'parents' => $parents])
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary">Create Category</button>
                </div>
            </form>
        </div>
    </div>
@endsection
