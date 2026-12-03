<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductType;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\StockService;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Picqer\Barcode\BarcodeGeneratorSVG;

class ProductController extends Controller
{
    public function __construct(private StockService $stockService)
    {
    }

    public function index(Request $request): View
    {
        $products = Product::query()
            ->with(['category', 'subcategory', 'brand', 'unit'])
            ->withSum('warehouseStocks as total_stock', 'quantity')
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->search.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('barcode', 'like', $term));
            })
            ->when($request->filled('category'), fn ($q) => $q->where(fn ($query) => $query->where('category_id', $request->category)->orWhere('subcategory_id', $request->category)))
            ->when($request->filled('brand'), fn ($q) => $q->where('brand_id', $request->brand))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('stock'), function ($query) use ($request) {
                if ($request->stock === 'low') {
                    $query->whereRaw('COALESCE((SELECT SUM(quantity) FROM warehouse_stocks WHERE warehouse_stocks.product_id = products.id), 0) <= products.min_stock')
                        ->whereRaw('COALESCE((SELECT SUM(quantity) FROM warehouse_stocks WHERE warehouse_stocks.product_id = products.id), 0) > 0');
                } elseif ($request->stock === 'out') {
                    $query->whereRaw('COALESCE((SELECT SUM(quantity) FROM warehouse_stocks WHERE warehouse_stocks.product_id = products.id), 0) <= 0');
                }
            })
            ->when($request->filled('sort'), function ($query) use ($request) {
                match ($request->sort) {
                    'name' => $query->orderBy('name'),
                    'price_low' => $query->orderBy('selling_price'),
                    'price_high' => $query->orderByDesc('selling_price'),
                    default => $query->latest(),
                };
            }, fn ($q) => $q->latest())
            ->paginate(15)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::whereNull('parent_id')->orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('products.create', $this->formData());
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $product = DB::transaction(function () use ($request, $data) {
            $data['sku'] = $data['sku'] ?: $this->generateSku();
            $data['barcode'] = $data['barcode'] ?: $this->generateBarcode();
            $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(5));

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('products', 'public');
            }

            $product = Product::create($data);

            if ($request->hasFile('gallery')) {
                foreach ($request->file('gallery') as $index => $file) {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'path' => $file->store('products/gallery', 'public'),
                        'is_primary' => $index === 0 && ! $product->image,
                    ]);
                }
            }

            if (! empty($data['opening_stock']) && (float) $data['opening_stock'] > 0) {
                $this->stockService->increase(
                    (int) $data['opening_warehouse_id'],
                    $product->id,
                    (float) $data['opening_stock'],
                    'opening',
                    $product,
                    (float) $product->purchase_price,
                    'Opening stock'
                );
            }

            return $product;
        });

        ActivityLog::record('create', 'products', "Created product {$product->name}", $product);

        return redirect()->route('products.index')->with('success', 'Product created successfully.');
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'subcategory', 'brand', 'unit', 'productType']);

        return view('products.show', [
            'product' => $product,
            'stocks' => WarehouseStock::with('warehouse')->where('product_id', $product->id)->get(),
            'movements' => StockMovement::with(['warehouse', 'user'])->where('product_id', $product->id)->latest('moved_at')->limit(15)->get(),
            'recentSales' => $product->saleItems()->with('sale.customer')->latest()->limit(10)->get(),
        ]);
    }

    public function edit(Product $product): View
    {
        return view('products.edit', array_merge($this->formData(), ['product' => $product]));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $data, $product) {
            if ($request->hasFile('image')) {
                if ($product->image) {
                    Storage::disk('public')->delete($product->image);
                }
                $data['image'] = $request->file('image')->store('products', 'public');
            }

            $data['sku'] = $data['sku'] ?: $product->sku;

            $product->update($data);

            if ($request->hasFile('gallery')) {
                foreach ($request->file('gallery') as $file) {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'path' => $file->store('products/gallery', 'public'),
                        'is_primary' => false,
                    ]);
                }
            }
        });

        ActivityLog::record('update', 'products', "Updated product {$product->name}", $product);

        return redirect()->route('products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ((float) $product->stockIn() > 0) {
            return back()->with('error', 'This product still has stock. Adjust stock to zero before deleting, or mark it inactive.');
        }

        if ($product->saleItems()->exists() || $product->purchaseItems()->exists()) {
            return back()->with('error', 'This product appears in transaction history. Mark it inactive instead of deleting.');
        }

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->path);
        }

        $product->delete();
        ActivityLog::record('delete', 'products', "Deleted product {$product->name}", $product);

        return redirect()->route('products.index')->with('success', 'Product deleted successfully.');
    }

    public function barcode(Product $product): View
    {
        $generator = new BarcodeGeneratorSVG();
        $barcode = $product->barcode ?: $product->sku;

        $svg = $generator->getBarcode($barcode, $generator::TYPE_CODE_128, 2, 60);

        $qr = (new SvgWriter())->write(new QrCode(data: $product->barcode ?: $product->sku, size: 220, margin: 8));

        return view('products.barcode', [
            'product' => $product,
            'barcodeSvg' => $svg,
            'qrSvg' => $qr->getString(),
        ]);
    }

    public function importForm(): View
    {
        return view('products.import');
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($handle);

        if (! $header) {
            return back()->with('error', 'The uploaded file is empty.');
        }

        $header = array_map(fn ($h) => Str::slug(trim((string) $h), '_'), $header);
        $required = ['name', 'category', 'purchase_price', 'selling_price'];

        if (array_diff($required, $header)) {
            return back()->with('error', 'Missing required columns: '.implode(', ', array_diff($required, $header)).'. Download the sample template.');
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($handle, $header, $request, &$created, &$updated, &$skipped, &$errors) {
            $rowNumber = 1;

            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;

                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $data = array_combine(array_slice($header, 0, count($row)), array_slice($row, 0, count($header)));

                try {
                    if (empty($data['name']) || ! is_numeric($data['purchase_price'] ?? null) || ! is_numeric($data['selling_price'] ?? null)) {
                        throw new \RuntimeException('Name and numeric prices are required.');
                    }

                    $category = Category::firstOrCreate(
                        ['name' => trim($data['category'])],
                        ['slug' => Str::slug($data['category']).'-'.Str::lower(Str::random(4)), 'status' => 'active']
                    );

                    $brand = ! empty($data['brand']) ? Brand::firstOrCreate(['name' => trim($data['brand'])], ['slug' => Str::slug($data['brand']).'-'.Str::lower(Str::random(4)), 'status' => 'active']) : null;
                    $unit = ! empty($data['unit']) ? Unit::firstOrCreate(['name' => trim($data['unit'])], ['short_name' => Str::limit(trim($data['unit']), 10, ''), 'status' => 'active']) : null;

                    $sku = trim($data['sku'] ?? '') ?: $this->generateSku();
                    $existing = Product::where('sku', $sku)->orWhere('barcode', trim($data['barcode'] ?? ''))->first();

                    $payload = [
                        'name' => trim($data['name']),
                        'category_id' => $category->id,
                        'brand_id' => $brand?->id,
                        'unit_id' => $unit?->id,
                        'purchase_price' => (float) $data['purchase_price'],
                        'selling_price' => (float) $data['selling_price'],
                        'tax_rate' => (float) ($data['tax_rate'] ?? 0),
                        'min_stock' => (float) ($data['min_stock'] ?? 5),
                        'barcode' => trim($data['barcode'] ?? '') ?: $this->generateBarcode(),
                        'status' => 'active',
                    ];

                    if ($existing) {
                        $existing->update(array_diff_key($payload, ['barcode' => '']));
                        $updated++;
                        continue;
                    }

                    $payload['sku'] = $sku;
                    $payload['slug'] = Str::slug($payload['name']).'-'.Str::lower(Str::random(5));
                    $product = Product::create($payload);
                    $created++;

                    $opening = (float) ($data['opening_stock'] ?? 0);

                    if ($opening > 0) {
                        $this->stockService->increase($request->warehouse_id, $product->id, $opening, 'opening', $product, (float) $product->purchase_price, 'Imported opening stock');
                    }
                } catch (\Throwable $e) {
                    $skipped++;
                    $errors[] = "Row {$rowNumber}: ".$e->getMessage();
                }
            }
        });

        fclose($handle);

        ActivityLog::record('import', 'products', "Imported products: {$created} created, {$updated} updated, {$skipped} skipped");

        $message = "Import complete: {$created} created, {$updated} updated, {$skipped} skipped.";

        return redirect()->route('products.index')
            ->with('success', $message)
            ->with('import_errors', array_slice($errors, 0, 10));
    }

    public function export(Request $request)
    {
        $products = Product::with(['category', 'brand', 'unit'])->withSum('warehouseStocks as total_stock', 'quantity')->orderBy('name')->get();

        return response()->streamDownload(function () use ($products) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Name', 'SKU', 'Barcode', 'Category', 'Brand', 'Unit', 'Purchase Price', 'Selling Price', 'Tax %', 'Min Stock', 'Current Stock', 'Status']);

            foreach ($products as $product) {
                fputcsv($out, [
                    $product->name, $product->sku, $product->barcode, $product->category?->name,
                    $product->brand?->name, $product->unit?->short_name, $product->purchase_price,
                    $product->selling_price, $product->tax_rate, $product->min_stock,
                    (float) ($product->total_stock ?? 0), $product->status,
                ]);
            }

            fclose($out);
        }, 'products-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importTemplate()
    {
        $rows = [
            ['Name', 'SKU', 'Barcode', 'Category', 'Brand', 'Unit', 'Purchase Price', 'Selling Price', 'Tax Rate', 'Min Stock', 'Opening Stock'],
            ['Sample Product', 'SKU-001', '', 'General', 'No Brand', 'Piece', '100', '150', '0', '5', '20'],
        ];

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'product-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function formData(): array
    {
        return [
            'categories' => Category::whereNull('parent_id')->orderBy('name')->get(),
            'subcategories' => Category::whereNotNull('parent_id')->orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
            'types' => ProductType::orderBy('name')->get(),
            'warehouses' => Warehouse::active()->orderBy('name')->get(),
        ];
    }

    private function generateSku(): string
    {
        do {
            $sku = 'SKU-'.strtoupper(Str::random(8));
        } while (Product::where('sku', $sku)->exists());

        return $sku;
    }

    private function generateBarcode(): string
    {
        do {
            $base = '200'.str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT);
            $sum = 0;

            for ($i = 0; $i < 12; $i++) {
                $sum += (int) $base[$i] * ($i % 2 === 0 ? 1 : 3);
            }

            $check = (10 - ($sum % 10)) % 10;
            $barcode = $base.$check;
        } while (Product::where('barcode', $barcode)->exists());

        return $barcode;
    }
}
