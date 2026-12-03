<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GlobalSearchController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->input('q'));
        $like = '%'.$term.'%';

        $products = $term === '' ? collect() : Product::with('category')
            ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('sku', 'like', $like)->orWhere('barcode', 'like', $like))
            ->limit(20)->get();

        $sales = $term === '' ? collect() : Sale::with('customer')
            ->where('invoice_no', 'like', $like)
            ->limit(10)->get();

        $purchases = $term === '' ? collect() : Purchase::with('supplier')
            ->where('reference_no', 'like', $like)
            ->limit(10)->get();

        $customers = $term === '' ? collect() : Customer::where(fn ($q) => $q->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like))
            ->limit(10)->get();

        return view('search.index', compact('term', 'products', 'sales', 'purchases', 'customers'));
    }
}
