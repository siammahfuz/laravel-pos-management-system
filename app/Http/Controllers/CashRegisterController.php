<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CashRegister;
use App\Models\PaymentMethod;
use App\Models\Warehouse;
use App\Services\CashRegisterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashRegisterController extends Controller
{
    public function __construct(private CashRegisterService $service)
    {
    }

    public function index(Request $request): View
    {
        $registers = CashRegister::with(['user', 'warehouse'])
            ->when(auth()->user()->hasRole('Cashier') && ! auth()->user()->can('settings.manage'), fn ($q) => $q->where('user_id', auth()->id()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('opened_at')
            ->paginate(15)
            ->withQueryString();

        return view('cash-registers.index', [
            'registers' => $registers,
            'openRegister' => CashRegister::with('transactions')->where('user_id', auth()->id())->where('status', 'open')->first(),
            'warehouses' => Warehouse::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'opening_balance' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $register = $this->service->open(
            Warehouse::findOrFail($data['warehouse_id']),
            (float) $data['opening_balance'],
            auth()->user(),
            $data['note'] ?? null
        );

        ActivityLog::record('open', 'cash-register', 'Opened cash register', $register);

        return redirect()->route('cash-registers.show', $register)->with('success', 'Cash register opened.');
    }

    public function show(CashRegister $cashRegister): View
    {
        return view('cash-registers.show', [
            'register' => $cashRegister->load(['user', 'warehouse', 'transactions.paymentMethod', 'transactions.user']),
            'paymentMethods' => PaymentMethod::active()->get(),
        ]);
    }

    public function close(Request $request, CashRegister $cashRegister): RedirectResponse
    {
        $data = $request->validate([
            'closing_balance' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->close($cashRegister, (float) $data['closing_balance'], $data['note'] ?? null);
        ActivityLog::record('close', 'cash-register', 'Closed cash register', $cashRegister);

        return redirect()->route('cash-registers.show', $cashRegister)->with('success', 'Cash register closed and balanced.');
    }

    public function movement(Request $request, CashRegister $cashRegister): RedirectResponse
    {
        $data = $request->validate([
            'direction' => ['required', 'in:in,out'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $this->service->manualMovement($cashRegister, $data['direction'], (float) $data['amount'], $data['description']);
        ActivityLog::record('movement', 'cash-register', "Recorded cash {$data['direction']}", $cashRegister);

        return back()->with('success', 'Cash movement recorded.');
    }
}
