<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $suppliers = Supplier::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->search.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('company_name', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('email', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('due'), fn ($q) => $request->due === 'yes' ? $q->where('balance', '>', 0) : $q->where('balance', '<=', 0))
            ->withCount('purchases')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'totals' => [
                'count' => Supplier::count(),
                'payable' => Supplier::where('balance', '>', 0)->sum('balance'),
            ],
        ]);
    }

    public function create(): View
    {
        return view('suppliers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateSupplier($request);

        $supplier = DB::transaction(function () use ($data) {
            $opening = (float) ($data['opening_balance'] ?? 0);
            $data['balance'] = $opening;
            $supplier = Supplier::create($data);

            if ($opening != 0.0) {
                SupplierTransaction::create([
                    'supplier_id' => $supplier->id,
                    'user_id' => auth()->id(),
                    'type' => 'opening',
                    'amount' => abs($opening),
                    'balance_after' => $opening,
                    'description' => 'Opening balance',
                    'transacted_at' => now(),
                ]);
            }

            return $supplier;
        });

        ActivityLog::record('create', 'suppliers', "Created supplier {$supplier->name}", $supplier);

        return redirect()->route('suppliers.index')->with('success', 'Supplier created successfully.');
    }

    public function show(Supplier $supplier): View
    {
        return view('suppliers.show', [
            'supplier' => $supplier,
            'transactions' => $supplier->transactions()->with('user')->latest('transacted_at')->latest('id')->paginate(20),
            'purchases' => $supplier->purchases()->with('warehouse')->latest('purchase_date')->limit(10)->get(),
            'paymentMethods' => PaymentMethod::active()->get(),
            'summary' => [
                'purchases' => $supplier->purchases()->sum('grand_total'),
                'paid' => $supplier->purchases()->sum('paid_amount'),
                'count' => $supplier->purchases()->count(),
            ],
        ]);
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $this->validateSupplier($request, $supplier);
        $supplier->update($data);

        ActivityLog::record('update', 'suppliers', "Updated supplier {$supplier->name}", $supplier);

        return redirect()->route('suppliers.index')->with('success', 'Supplier updated successfully.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists()) {
            return back()->with('error', 'This supplier has purchase history and cannot be deleted. Mark it inactive instead.');
        }

        if ((float) $supplier->balance != 0.0) {
            return back()->with('error', 'Settle the supplier balance before deleting.');
        }

        $supplier->delete();
        ActivityLog::record('delete', 'suppliers', "Deleted supplier {$supplier->name}", $supplier);

        return redirect()->route('suppliers.index')->with('success', 'Supplier deleted successfully.');
    }

    public function recordPayment(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $amount = round((float) $data['amount'], 2);

        if ($amount > (float) $supplier->balance) {
            return back()->with('error', 'Payment exceeds the supplier outstanding payable.');
        }

        DB::transaction(function () use ($supplier, $data, $amount) {
            $supplier->balance = round((float) $supplier->balance - $amount, 2);
            $supplier->total_paid = round((float) $supplier->total_paid + $amount, 2);
            $supplier->save();

            SupplierTransaction::create([
                'supplier_id' => $supplier->id,
                'user_id' => auth()->id(),
                'type' => 'payment',
                'amount' => $amount,
                'balance_after' => $supplier->balance,
                'description' => $data['note'] ?? 'Supplier payment on account',
                'transacted_at' => now(),
            ]);

            $method = PaymentMethod::find($data['payment_method_id']);

            if ($method?->is_cash) {
                app(\App\Services\CashRegisterService::class)->record(
                    'supplier_payment', 'out', $amount, $method, $supplier, 'Supplier account payment'
                );
            }
        });

        ActivityLog::record('payment', 'suppliers', "Paid {$amount} to {$supplier->name}", $supplier);

        return back()->with('success', 'Supplier payment recorded successfully.');
    }

    public function ledger(Supplier $supplier)
    {
        $transactions = $supplier->transactions()->with('user')->orderBy('transacted_at')->orderBy('id')->get();

        return response()->streamDownload(function () use ($supplier, $transactions) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Type', 'Description', 'Amount', 'Balance After']);
            foreach ($transactions as $tx) {
                fputcsv($out, [
                    $tx->transacted_at?->format('Y-m-d H:i'),
                    ucfirst(str_replace('_', ' ', $tx->type)),
                    $tx->description,
                    $tx->amount,
                    $tx->balance_after,
                ]);
            }
            fclose($out);
        }, 'supplier-ledger-'.$supplier->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validateSupplier(Request $request, ?Supplier $supplier = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('suppliers', 'email')->ignore($supplier?->id)],
            'address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'status' => ['required', 'in:active,inactive'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($supplier) {
            unset($data['opening_balance']);
        }

        return $data;
    }
}
