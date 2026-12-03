<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseCategoryController extends Controller
{
    public function index(): View
    {
        return view('expense-categories.index', [
            'categories' => ExpenseCategory::withCount('expenses')->withSum('expenses as total_amount', 'amount')->orderBy('name')->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:expense_categories,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $category = ExpenseCategory::create($data);
        ActivityLog::record('create', 'expense-categories', "Created expense category {$category->name}", $category);

        return back()->with('success', 'Expense category created successfully.');
    }

    public function update(Request $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('expense_categories', 'name')->ignore($expenseCategory->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $expenseCategory->update($data);
        ActivityLog::record('update', 'expense-categories', "Updated expense category {$expenseCategory->name}", $expenseCategory);

        return back()->with('success', 'Expense category updated successfully.');
    }

    public function destroy(ExpenseCategory $expenseCategory): RedirectResponse
    {
        if ($expenseCategory->expenses()->exists()) {
            return back()->with('error', 'This category has expenses recorded and cannot be deleted.');
        }

        $expenseCategory->delete();
        ActivityLog::record('delete', 'expense-categories', "Deleted expense category {$expenseCategory->name}", $expenseCategory);

        return back()->with('success', 'Expense category deleted successfully.');
    }
}
