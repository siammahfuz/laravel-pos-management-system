<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function index(): View
    {
        return view('payment-methods.index', [
            'methods' => PaymentMethod::withCount('salePayments')->orderBy('name')->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:payment_methods,name'],
            'code' => ['required', 'string', 'max:40', 'alpha_dash', 'unique:payment_methods,code'],
            'is_cash' => ['nullable', 'boolean'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $method = PaymentMethod::create($data);
        ActivityLog::record('create', 'payment-methods', "Created payment method {$method->name}", $method);

        return back()->with('success', 'Payment method created successfully.');
    }

    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('payment_methods', 'name')->ignore($paymentMethod->id)],
            'code' => ['required', 'string', 'max:40', 'alpha_dash', Rule::unique('payment_methods', 'code')->ignore($paymentMethod->id)],
            'is_cash' => ['nullable', 'boolean'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $paymentMethod->update($data);
        ActivityLog::record('update', 'payment-methods', "Updated payment method {$paymentMethod->name}", $paymentMethod);

        return back()->with('success', 'Payment method updated successfully.');
    }

    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        if ($paymentMethod->salePayments()->exists()) {
            return back()->with('error', 'This payment method is used in sales and cannot be deleted.');
        }

        $paymentMethod->delete();
        ActivityLog::record('delete', 'payment-methods', "Deleted payment method {$paymentMethod->name}", $paymentMethod);

        return back()->with('success', 'Payment method deleted successfully.');
    }
}
