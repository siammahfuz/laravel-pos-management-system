@extends('layouts.app')
@section('title', 'Expense Categories')

@section('content')
    <x-page-header title="Expense Categories" subtitle="Group operating costs for reporting">
        <x-slot:actions>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createCategory"><i class="bi bi-plus-lg me-1"></i> Add Category</button>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Category</th><th class="text-end">Expenses</th><th class="text-end">Total</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $category->name }}</div>
                                <div class="text-secondary" style="font-size:.72rem;">{{ $category->description ? \Illuminate\Support\Str::limit($category->description, 60) : 'No description' }}</div>
                            </td>
                            <td class="text-end">{{ number_format($category->expenses_count) }}</td>
                            <td class="text-end fw-semibold">{{ money((float) $category->total_amount) }}</td>
                            <td><x-status-badge :status="$category->status" /></td>
                            <td>
                                <div class="table-actions">
                                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#editCategory{{ $category->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('expense-categories.destroy', $category) }}" data-confirm="Delete {{ $category->name }}?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-light text-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <div class="modal fade" id="editCategory{{ $category->id }}" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <form method="POST" action="{{ route('expense-categories.update', $category) }}" class="modal-content border-0 rounded-4">
                                    @csrf @method('PUT')
                                    <div class="modal-header border-0"><h5 class="modal-title">Edit Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <div class="modal-body pt-0">
                                        <div class="mb-3">
                                            <label class="form-label">Name <span class="text-danger">*</span></label>
                                            <input type="text" name="name" value="{{ $category->name }}" class="form-control" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Description</label>
                                            <textarea name="description" rows="2" class="form-control">{{ $category->description }}</textarea>
                                        </div>
                                        <div>
                                            <label class="form-label">Status</label>
                                            <select name="status" class="form-select">
                                                <option value="active" @selected($category->status === 'active')>Active</option>
                                                <option value="inactive" @selected($category->status === 'inactive')>Inactive</option>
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
                        <tr><td colspan="5"><x-empty-state icon="bi-folder2-open" title="No expense categories" message="Create categories such as rent, utilities and salaries." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($categories->hasPages())<div class="card-body border-top">{{ $categories->links() }}</div>@endif
    </div>

    <div class="modal fade" id="createCategory" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('expense-categories.store') }}" class="modal-content border-0 rounded-4">
                @csrf
                <div class="modal-header border-0"><h5 class="modal-title">Add Expense Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body pt-0">
                    <div class="mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" rows="2" class="form-control">{{ old('description') }}</textarea>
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
                    <button class="btn btn-primary">Create Category</button>
                </div>
            </form>
        </div>
    </div>
@endsection
