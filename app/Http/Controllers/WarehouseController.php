<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(): View
    {
        $warehouses = Warehouse::withCount('stocks')
            ->withSum('stocks as total_units', 'quantity')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->paginate(15);

        return view('warehouses.index', compact('warehouses'));
    }

    public function create(): View
    {
        return view('warehouses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateWarehouse($request);

        $warehouse = DB::transaction(function () use ($data) {
            if (! empty($data['is_default'])) {
                Warehouse::where('is_default', true)->update(['is_default' => false]);
            }

            if (! Warehouse::exists()) {
                $data['is_default'] = true;
            }

            return Warehouse::create($data);
        });

        ActivityLog::record('create', 'warehouses', "Created warehouse {$warehouse->name}", $warehouse);

        return redirect()->route('warehouses.index')->with('success', 'Warehouse created successfully.');
    }

    public function edit(Warehouse $warehouse): View
    {
        return view('warehouses.edit', compact('warehouse'));
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $data = $this->validateWarehouse($request, $warehouse);

        DB::transaction(function () use ($data, $warehouse) {
            if (! empty($data['is_default'])) {
                Warehouse::where('id', '!=', $warehouse->id)->where('is_default', true)->update(['is_default' => false]);
            }

            $warehouse->update($data);
        });

        ActivityLog::record('update', 'warehouses', "Updated warehouse {$warehouse->name}", $warehouse);

        return redirect()->route('warehouses.index')->with('success', 'Warehouse updated successfully.');
    }

    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        if ($warehouse->is_default) {
            return back()->with('error', 'The default warehouse cannot be deleted.');
        }

        if ((float) $warehouse->stocks()->sum('quantity') > 0) {
            return back()->with('error', 'Transfer or adjust stock to zero before deleting this warehouse.');
        }

        if ($warehouse->sales()->exists() || $warehouse->purchases()->exists()) {
            return back()->with('error', 'This warehouse has transaction history and cannot be deleted. Mark it inactive instead.');
        }

        $warehouse->update(['status' => 'inactive']);
        $warehouse->delete();

        ActivityLog::record('delete', 'warehouses', "Deleted warehouse {$warehouse->name}", $warehouse);

        return redirect()->route('warehouses.index')->with('success', 'Warehouse removed.');
    }

    private function validateWarehouse(Request $request, ?Warehouse $warehouse = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:40', Rule::unique('warehouses', 'code')->ignore($warehouse?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_default' => ['nullable', 'boolean'],
            'status' => ['required', 'in:active,inactive'],
        ]);
    }
}
