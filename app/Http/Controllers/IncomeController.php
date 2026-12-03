<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CashTransaction;
use App\Models\Income;
use App\Models\PaymentMethod;
use App\Models\Warehouse;
use App\Support\DocumentNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IncomeController extends Controller
{
    public function index(Request $request): View
    {
        $incomes = Income::with(['warehouse', 'paymentMethod', 'user'])
            ->when($request->filled('search'), fn ($q) => $q->where('reference_no', 'like', '%'.$request->search.'%')->orWhere('source', 'like', '%'.$request->search.'%'))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('income_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('income_date', '<=', $request->to))
            ->latest('income_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('incomes.index', [
            'incomes' => $incomes,
            'total' => (clone $incomes)->getCollection()->sum('amount'),
        ]);
    }

    public function create(): View
    {
        return view('incomes.create', [
            'warehouses' => Warehouse::active()->orderBy('name')->get(),
            'paymentMethods' => PaymentMethod::active()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source' => ['required', 'string', 'max:150'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'payment_method_id' => ['nullable', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'income_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $income = DB::transaction(function () use ($data) {
            $data['reference_no'] = DocumentNumber::generate('income', 'INC');
            $data['user_id'] = auth()->id();
            $data['income_date'] = $data['income_date'] ?? now();

            $income = Income::create($data);

            if ($income->payment_method_id && $income->paymentMethod?->is_cash) {
                $register = \App\Models\CashRegister::where('user_id', auth()->id())->where('status', 'open')->first();
                if ($register) {
                    CashTransaction::create([
                        'cash_register_id' => $register->id,
                        'user_id' => auth()->id(),
                        'payment_method_id' => $income->payment_method_id,
                        'type' => 'cash_in',
                        'direction' => 'in',
                        'amount' => $income->amount,
                        'reference_type' => Income::class,
                        'reference_id' => $income->id,
                        'description' => "Income {$income->reference_no}: {$income->source}",
                        'transacted_at' => now(),
                    ]);
                }
            }

            return $income;
        });

        ActivityLog::record('create', 'incomes', "Recorded income {$income->reference_no}", $income);

        return redirect()->route('incomes.index')->with('success', 'Income recorded successfully.');
    }

    public function destroy(Income $income): RedirectResponse
    {
        $income->delete();
        ActivityLog::record('delete', 'incomes', "Deleted income {$income->reference_no}", $income);

        return redirect()->route('incomes.index')->with('success', 'Income deleted successfully.');
    }

    public function export(Request $request)
    {
        $incomes = Income::with(['paymentMethod', 'user'])
            ->when($request->filled('from'), fn ($q) => $q->whereDate('income_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('income_date', '<=', $request->to))
            ->latest('income_date')
            ->get();

        return response()->streamDownload(function () use ($incomes) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Reference', 'Date', 'Source', 'Amount', 'Payment Method', 'Note']);
            foreach ($incomes as $income) {
                fputcsv($out, [
                    $income->reference_no,
                    $income->income_date?->format('Y-m-d'),
                    $income->source,
                    $income->amount,
                    $income->paymentMethod?->name,
                    $income->note,
                ]);
            }
            fclose($out);
        }, 'incomes-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
