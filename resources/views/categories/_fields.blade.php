<div class="row g-3">
    <div class="col-12">
        <label class="form-label">Name <span class="text-danger">*</span></label>
        <input type="text" name="name" value="{{ old('name', $category?->name) }}" class="form-control" required>
    </div>
    <div class="col-12">
        <label class="form-label">Parent Category</label>
        <select name="parent_id" class="form-select">
            <option value="">None (top level)</option>
            @foreach ($parents->where('id', '!=', $category?->id) as $parent)
                <option value="{{ $parent->id }}" @selected(old('parent_id', $category?->parent_id) == $parent->id)>{{ $parent->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12">
        <label class="form-label">Description</label>
        <textarea name="description" rows="2" class="form-control">{{ old('description', $category?->description) }}</textarea>
    </div>
    <div class="col-12">
        <label class="form-label">Image</label>
        <input type="file" name="image" accept="image/*" class="form-control">
        @if ($category?->image)
            <img src="{{ asset('storage/'.$category->image) }}" alt="" class="rounded-2 mt-2" style="height:60px;">
        @endif
    </div>
    <div class="col-12">
        <label class="form-label">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select" required>
            <option value="active" @selected(old('status', $category?->status ?? 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $category?->status) === 'inactive')>Inactive</option>
        </select>
    </div>
</div>
