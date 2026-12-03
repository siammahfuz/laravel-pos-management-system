<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\CustomerTransaction;
use App\Models\PaymentMethod;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $customers = Customer::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->search.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('email', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('due'), fn ($q) => $request->due === 'yes' ? $q->where('balance', '>', 0) : $q->where('balance', '<=', 0))
            ->withCount('sales')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'totals' => [
                'count' => Customer::count(),
                'receivable' => Customer::where('balance', '>', 0)->sum('balance'),
            ],
        ]);
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCustomer($request);

        $customer = DB::transaction(function () use ($data) {
            $opening = (float) ($data['opening_balance'] ?? 0);
            $data['balance'] = $opening;
            $customer = Customer::create($data);

            if ($opening != 0.0) {
                CustomerTransaction::create([
                    'customer_id' => $customer->id,
                    'user_id' => auth()->id(),
                    'type' => 'opening',
                    'amount' => abs($opening),
                    'balance_after' => $opening,
                    'description' => 'Opening balance',
                    'transacted_at' => now(),
                ]);
            }

            return $customer;
        });

        ActivityLog::record('create', 'customers', "Created customer {$customer->name}", $customer);

        return redirect()->route('customers.index')->with('success', 'Customer created successfully.');
    }

    public function show(Customer $customer): View
    {
        return view('customers.show', [
            'customer' => $customer,
            'transactions' => $customer->transactions()->with('user')->latest('transacted_at')->latest('id')->paginate(20),
            'sales' => $customer->sales()->with('warehouse')->latest('sale_date')->limit(10)->get(),
            'paymentMethods' => PaymentMethod::active()->get(),
            'summary' => [
                'sales' => $customer->sales()->where('status', 'completed')->sum('grand_total'),
                'paid' => $customer->sales()->sum('paid_amount'),
                'returns' => $customer->sales()->where('status', 'returned')->count(),
            ],
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $this->validateCustomer($request, $customer);
        $customer->update($data);

        ActivityLog::record('update', 'customers', "Updated customer {$customer->name}", $customer);

        return redirect()->route('customers.index')->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->sales()->exists()) {
            return back()->with('error', 'This customer has sales history and cannot be deleted. Mark the account inactive instead.');
        }

        if ((float) $customer->balance != 0.0) {
            return back()->with('error', 'Settle the customer balance before deleting.');
        }

        $customer->delete();
        ActivityLog::record('delete', 'customers', "Deleted customer {$customer->name}", $customer);

        return redirect()->route('customers.index')->with('success', 'Customer deleted successfully.');
    }

    public function recordPayment(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $amount = round((float) $data['amount'], 2);

        if ($amount > (float) $customer->balance) {
            return back()->with('error', 'Payment exceeds the customer outstanding balance.');
        }

        DB::transaction(function () use ($customer, $data, $amount) {
            $customer->balance = round((float) $customer->balance - $amount, 2);
            $customer->total_paid = round((float) $customer->total_paid + $amount, 2);
            $customer->save();

            CustomerTransaction::create([
                'customer_id' => $customer->id,
                'user_id' => auth()->id(),
                'type' => 'payment',
                'amount' => $amount,
                'balance_after' => $customer->balance,
                'description' => $data['note'] ?? 'Customer payment on account',
                'transacted_at' => now(),
            ]);

            $method = PaymentMethod::find($data['payment_method_id']);

            if ($method?->is_cash) {
                app(\App\Services\CashRegisterService::class)->record(
                    'collection', 'in', $amount, $method, $customer, 'Customer account payment'
                );
            }
        });

        ActivityLog::record('payment', 'customers', "Received {$amount} from {$customer->name}", $customer);

        return back()->with('success', 'Customer payment recorded successfully.');
    }

    public function ledger(Customer $customer)
    {
        $transactions = $customer->transactions()->with('user')->orderBy('transacted_at')->orderBy('id')->get();

        return response()->streamDownload(function () use ($customer, $transactions) {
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
        }, 'customer-ledger-'.$customer->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validateCustomer(Request $request, ?Customer $customer = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('customers', 'email')->ignore($customer?->id)],
            'address' => ['nullable', 'string', 'max:1000'],
            'customer_type' => ['required', 'in:retail,wholesale'],
            'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'status' => ['required', 'in:active,inactive'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($customer) {
            unset($data['opening_balance']);
        }

        return $data;
    }
}
