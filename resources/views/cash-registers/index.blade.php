@extends('layouts.app')
@section('title', 'Cash Register')

@section('content')
    <x-page-header title="Cash Register" subtitle="Open, track and reconcile your daily cash drawer">
        @if ($registers->count())
            <x-slot:actions>
                <form method="GET" class="d-flex gap-2">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All sessions</option>
                        <option value="open" @selected(request('status') === 'open')>Open</option>
                        <option value="closed" @selected(request('status') === 'closed')>Closed</option>
                    </select>
                </form>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if ($openRegister)
        <div class="card mb-3 border-info-subtle">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="text-secondary small">Your register is open</div>
                    <div class="fs-4 fw-bold">{{ money((float) $openRegister->opening_balance) }} <span class="fs-6 fw-normal text-secondary">opening float</span></div>
                    <div class="text-secondary small">Opened {{ $openRegister->opened_at?->format('d M Y H:i') }} · {{ $openRegister->warehouse?->name }}</div>
                </div>
                <a href="{{ route('cash-registers.show', $openRegister) }}" class="btn btn-primary"><i class="bi bi-cash-coin me-1"></i> Manage Register</a>
            </div>
        </div>
    @elseif (auth()->user()->can('cash-register.manage'))
        <div class="row g-3 mb-3">
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header"><i class="bi bi-unlock me-1 text-primary"></i> Open Cash Register</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('cash-registers.store') }}" data-loading>
                            @csrf
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Warehouse <span class="text-danger">*</span></label>
                                    <select name="warehouse_id" class="form-select" required>
                                        @foreach ($warehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}" @selected($warehouse->is_default)>{{ $warehouse->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Opening Balance <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text">{{ currency_symbol() }}</span>
                                        <input type="number" step="0.01" min="0" name="opening_balance" value="{{ old('opening_balance', 0) }}" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Note</label>
                                    <input type="text" name="note" class="form-control" placeholder="Optional">
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-primary w-100"><i class="bi bi-unlock me-1"></i> Open Register</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-info-circle me-1 text-primary"></i> About cash sessions</div>
                    <div class="card-body small text-secondary">
                        <p>Open a register at the start of your shift and close it at the end. All cash sales, cash expenses, customer collections and supplier payments are tracked automatically against the open register.</p>
                        <ul class="mb-0 ps-3">
                            <li>Only one open register is allowed per user.</li>
                            <li>Expected balance is calculated from the recorded movements.</li>
                            <li>Closing records the counted balance and any variance.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header">Session History</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Opened</th>
                        <th>User</th>
                        <th>Warehouse</th>
                        <th class="text-end">Opening</th>
                        <th class="text-end">Expected</th>
                        <th class="text-end">Closing</th>
                        <th class="text-end">Difference</th>
                        <th>Status</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registers as $register)
                        <tr>
                            <td class="small">{{ $register->opened_at?->format('d M Y H:i') }}</td>
                            <td>{{ $register->user?->name }}</td>
                            <td>{{ $register->warehouse?->name }}</td>
                            <td class="text-end">{{ money((float) $register->opening_balance) }}</td>
                            <td class="text-end">{{ $register->status === 'closed' ? money((float) $register->expected_balance) : '—' }}</td>
                            <td class="text-end">{{ $register->closing_balance !== null ? money((float) $register->closing_balance) : '—' }}</td>
                            <td class="text-end fw-semibold {{ (float) $register->difference < 0 ? 'text-danger' : ((float) $register->difference > 0 ? 'text-success' : '') }}">
                                {{ $register->difference !== null ? money((float) $register->difference) : '—' }}
                            </td>
                            <td><x-status-badge :status="$register->status" /></td>
                            <td class="text-end"><a href="{{ route('cash-registers.show', $register) }}" class="btn btn-sm btn-light">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><x-empty-state icon="bi-cash-coin" title="No cash register sessions" message="Open a register to start tracking your cash drawer." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($registers->hasPages())<div class="card-body border-top">{{ $registers->links() }}</div>@endif
    </div>
@endsection
