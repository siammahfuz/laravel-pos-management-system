<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Models\Warehouse;
use App\Services\CashRegisterService;
use App\Support\DocumentNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(private CashRegisterService $cashRegisterService)
    {
    }

    public function index(Request $request): View
    {
        $expenses = Expense::with(['category', 'warehouse', 'paymentMethod', 'user'])
            ->when($request->filled('search'), fn ($q) => $q->where('reference_no', 'like', '%'.$request->search.'%')->orWhere('note', 'like', '%'.$request->search.'%'))
            ->when($request->filled('category'), fn ($q) => $q->where('expense_category_id', $request->category))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method_id', $request->payment_method))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('expense_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('expense_date', '<=', $request->to))
            ->latest('expense_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('expenses.index', [
            'expenses' => $expenses,
            'categories' => ExpenseCategory::orderBy('name')->get(),
            'paymentMethods' => PaymentMethod::active()->get(),
            'total' => (clone $expenses)->getCollection()->sum('amount'),
        ]);
    }

    public function create(): View
    {
        return view('expenses.create', [
            'categories' => ExpenseCategory::active()->orderBy('name')->get(),
            'warehouses' => Warehouse::active()->orderBy('name')->get(),
            'paymentMethods' => PaymentMethod::active()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'payment_method_id' => ['nullable', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'expense_date' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'client_token' => ['required', 'string', 'min:8', 'max:80'],
        ]);

        if (Expense::where('client_token', $data['client_token'])->exists()) {
            return back()->with('error', 'This expense has already been submitted.');
        }

        $expense = DB::transaction(function () use ($request, $data) {
            if ($request->hasFile('attachment')) {
                $data['attachment'] = $request->file('attachment')->store('expenses', 'public');
            }

            $data['reference_no'] = DocumentNumber::generate('expense', 'EXP');
            $data['user_id'] = auth()->id();
            $data['expense_date'] = $data['expense_date'] ?? now();

            $expense = Expense::create($data);

            if ($expense->payment_method_id && $expense->paymentMethod?->is_cash) {
                $this->cashRegisterService->record(
                    'expense', 'out', (float) $expense->amount, $expense->paymentMethod,
                    $expense, "Expense {$expense->reference_no}"
                );
            }

            return $expense;
        });

        ActivityLog::record('create', 'expenses', "Recorded expense {$expense->reference_no}", $expense);

        return redirect()->route('expenses.index')->with('success', 'Expense recorded successfully.');
    }

    public function edit(Expense $expense): View
    {
        return view('expenses.edit', [
            'expense' => $expense,
            'categories' => ExpenseCategory::orderBy('name')->get(),
            'warehouses' => Warehouse::active()->orderBy('name')->get(),
            'paymentMethods' => PaymentMethod::active()->get(),
        ]);
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $data = $request->validate([
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'payment_method_id' => ['nullable', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'expense_date' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        if ($request->hasFile('attachment')) {
            if ($expense->attachment) {
                Storage::disk('public')->delete($expense->attachment);
            }
            $data['attachment'] = $request->file('attachment')->store('expenses', 'public');
        }

        $expense->update($data);
        ActivityLog::record('update', 'expenses', "Updated expense {$expense->reference_no}", $expense);

        return redirect()->route('expenses.index')->with('success', 'Expense updated successfully.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        if ($expense->attachment) {
            Storage::disk('public')->delete($expense->attachment);
        }

        $expense->delete();
        ActivityLog::record('delete', 'expenses', "Deleted expense {$expense->reference_no}", $expense);

        return redirect()->route('expenses.index')->with('success', 'Expense deleted successfully.');
    }

    public function export(Request $request)
    {
        $expenses = Expense::with(['category', 'paymentMethod', 'user'])
            ->when($request->filled('from'), fn ($q) => $q->whereDate('expense_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('expense_date', '<=', $request->to))
            ->latest('expense_date')
            ->get();

        return response()->streamDownload(function () use ($expenses) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Reference', 'Date', 'Category', 'Amount', 'Payment Method', 'Note', 'Recorded By']);
            foreach ($expenses as $expense) {
                fputcsv($out, [
                    $expense->reference_no,
                    $expense->expense_date?->format('Y-m-d'),
                    $expense->category?->name,
                    $expense->amount,
                    $expense->paymentMethod?->name,
                    $expense->note,
                    $expense->user?->name,
                ]);
            }
            fclose($out);
        }, 'expenses-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
