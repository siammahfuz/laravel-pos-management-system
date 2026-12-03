@extends('layouts.app')
@section('title', 'Stock Movements')

@section('content')
    <x-page-header title="Stock Movements" subtitle="Complete audit trail of every stock in, out and adjustment" :breadcrumbs="['Stock Overview' => route('inventory.index'), 'Movements' => '#']">
        <x-slot:actions>
            @can('inventory.adjust')
                <a href="{{ route('inventory.adjust.form') }}" class="btn btn-primary"><i class="bi bi-sliders me-1"></i> Adjust Stock</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Warehouse</label>
                    <select name="warehouse" class="form-select">
                        <option value="">All warehouses</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((int) request('warehouse') === $warehouse->id)>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select">
                        <option value="">All types</option>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(request('type') === $type)>{{ ucfirst(str_replace('_', ' ', $type)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
                <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('inventory.movements') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Warehouse</th>
                        <th>Type</th>
                        <th class="text-end">Quantity</th>
                        <th class="text-end">Balance After</th>
                        <th>By</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        @php
                            $incoming = in_array($movement->type, ['purchase', 'transfer_in', 'return_in', 'opening', 'adjustment_in', 'in'], true);
                            $positive = (float) $movement->quantity >= 0;
                        @endphp
                        <tr>
                            <td class="small text-secondary">{{ $movement->moved_at?->format('d M Y H:i') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $movement->product?->name }}</div>
                                <div class="text-secondary" style="font-size:.72rem;">{{ $movement->product?->sku }}</div>
                            </td>
                            <td>{{ $movement->warehouse?->name }}</td>
                            <td><span class="badge badge-soft-{{ $incoming || $positive ? 'success' : 'danger' }}">{{ ucfirst(str_replace('_', ' ', $movement->type)) }}</span></td>
                            <td class="text-end fw-semibold {{ $incoming || $positive ? 'text-success' : 'text-danger' }}">
                                {{ $positive ? '+' : '' }}{{ number_format((float) $movement->quantity, 2) }}
                            </td>
                            <td class="text-end">{{ number_format((float) $movement->balance_after, 2) }}</td>
                            <td class="small">{{ $movement->user?->name ?? 'System' }}</td>
                            <td class="small text-secondary">{{ \Illuminate\Support\Str::limit($movement->note, 45) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-empty-state icon="bi-clock-history" title="No stock movements yet" message="Movements are recorded automatically as you buy, sell, transfer and adjust stock." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movements->hasPages())<div class="card-body border-top">{{ $movements->links() }}</div>@endif
    </div>
@endsection
