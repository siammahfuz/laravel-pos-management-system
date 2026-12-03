<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ProductType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductTypeController extends Controller
{
    public function index(Request $request): View
    {
        $types = ProductType::withCount('products')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->search.'%'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('product-types.index', compact('types'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:product_types,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $type = ProductType::create($data);
        ActivityLog::record('create', 'product-types', "Created product type {$type->name}", $type);

        return back()->with('success', 'Product type created successfully.');
    }

    public function update(Request $request, ProductType $productType): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('product_types', 'name')->ignore($productType->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $productType->update($data);
        ActivityLog::record('update', 'product-types', "Updated product type {$productType->name}", $productType);

        return back()->with('success', 'Product type updated successfully.');
    }

    public function destroy(ProductType $productType): RedirectResponse
    {
        if ($productType->products()->exists()) {
            return back()->with('error', 'This product type is assigned to products and cannot be deleted.');
        }

        $productType->delete();
        ActivityLog::record('delete', 'product-types', "Deleted product type {$productType->name}", $productType);

        return back()->with('success', 'Product type deleted successfully.');
    }
}
