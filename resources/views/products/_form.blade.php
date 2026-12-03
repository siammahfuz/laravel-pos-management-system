@props(['product' => null, 'categories', 'subcategories', 'brands', 'units', 'types', 'warehouses'])

<form method="POST" action="{{ $product ? route('products.update', $product) : route('products.store') }}" enctype="multipart/form-data" data-loading>
    @csrf
    @if ($product) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">Product Information</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Product Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $product?->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Product Type</label>
                            <select name="product_type_id" class="form-select">
                                <option value="">Select type</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->id }}" @selected(old('product_type_id', $product?->product_type_id) == $type->id)>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">SKU</label>
                            <input type="text" name="sku" value="{{ old('sku', $product?->sku) }}" class="form-control @error('sku') is-invalid @enderror" placeholder="Auto-generated if blank">
                            @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Barcode</label>
                            <input type="text" name="barcode" value="{{ old('barcode', $product?->barcode) }}" class="form-control @error('barcode') is-invalid @enderror" placeholder="Auto-generated if blank">
                            @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="active" @selected(old('status', $product?->status ?? 'active') === 'active')>Active</option>
                                <option value="inactive" @selected(old('status', $product?->status) === 'inactive')>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select tom-select" required>
                                <option value="">Select category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id', $product?->category_id) == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Subcategory</label>
                            <select name="subcategory_id" class="form-select tom-select">
                                <option value="">None</option>
                                @foreach ($subcategories as $category)
                                    <option value="{{ $category->id }}" @selected(old('subcategory_id', $product?->subcategory_id) == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Brand</label>
                            <select name="brand_id" class="form-select tom-select">
                                <option value="">No brand</option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand->id }}" @selected(old('brand_id', $product?->brand_id) == $brand->id)>{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Unit</label>
                            <select name="unit_id" class="form-select tom-select">
                                <option value="">Select unit</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}" @selected(old('unit_id', $product?->unit_id) == $unit->id)>{{ $unit->name }} ({{ $unit->short_name }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expiry Date</label>
                            <input type="date" name="expiry_date" value="{{ old('expiry_date', $product?->expiry_date?->format('Y-m-d')) }}" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" rows="3" class="form-control">{{ old('description', $product?->description) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Pricing &amp; Tax</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Purchase Price <span class="text-danger">*</span></label>
                            <div class="input-group"><span class="input-group-text">{{ currency_symbol() }}</span>
                                <input type="number" step="0.01" min="0" name="purchase_price" value="{{ old('purchase_price', $product?->purchase_price) }}" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Selling Price <span class="text-danger">*</span></label>
                            <div class="input-group"><span class="input-group-text">{{ currency_symbol() }}</span>
                                <input type="number" step="0.01" min="0" name="selling_price" value="{{ old('selling_price', $product?->selling_price) }}" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Wholesale Price</label>
                            <div class="input-group"><span class="input-group-text">{{ currency_symbol() }}</span>
                                <input type="number" step="0.01" min="0" name="wholesale_price" value="{{ old('wholesale_price', $product?->wholesale_price) }}" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tax Rate (%)</label>
                            <input type="number" step="0.01" min="0" max="100" name="tax_rate" value="{{ old('tax_rate', $product?->tax_rate ?? 0) }}" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Discount</label>
                            <input type="number" step="0.01" min="0" name="discount" value="{{ old('discount', $product?->discount ?? 0) }}" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Low Stock Alert <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="min_stock" value="{{ old('min_stock', $product?->min_stock ?? 5) }}" class="form-control" required>
                        </div>
                        @unless ($product)
                            <div class="col-md-3">
                                <label class="form-label">Opening Stock</label>
                                <input type="number" step="0.01" min="0" name="opening_stock" value="{{ old('opening_stock', 0) }}" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Opening Warehouse</label>
                                <select name="opening_warehouse_id" class="form-select">
                                    <option value="">Select warehouse</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" @selected(old('opening_warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endunless
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">Images</div>
                <div class="card-body">
                    <label class="form-label">Primary Image</label>
                    <input type="file" name="image" accept="image/*" class="form-control mb-2">
                    @if ($product?->image)
                        <img src="{{ $product->image_url }}" alt="" class="rounded-3 mb-2 w-100" style="height:160px;object-fit:cover;">
                    @endif
                    <label class="form-label mt-2">Gallery (max 5)</label>
                    <input type="file" name="gallery[]" accept="image/*" multiple class="form-control">
                    @if ($product?->images->count())
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            @foreach ($product->images as $image)
                                <img src="{{ asset('storage/'.$image->path) }}" alt="" class="rounded-2" style="width:54px;height:54px;object-fit:cover;">
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check2 me-1"></i> {{ $product ? 'Update Product' : 'Create Product' }}</button>
                    <a href="{{ route('products.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
