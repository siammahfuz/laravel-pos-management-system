@extends('layouts.app')
@section('title', 'Warehouses')

@section('content')
    <x-page-header title="Warehouses" subtitle="Physical locations and stock distribution points">
        <x-slot:actions>
            @can('warehouses.manage')
                <a href="{{ route('warehouses.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Warehouse</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Warehouse</th>
                        <th>Code</th>
                        <th>Contact</th>
                        <th class="text-end">SKUs</th>
                        <th class="text-end">Units</th>
                        <th>Default</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($warehouses as $warehouse)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $warehouse->name }}</div>
                                <div class="text-secondary" style="font-size:.72rem;">{{ \Illuminate\Support\Str::limit($warehouse->address, 55) ?: 'No address' }}</div>
                            </td>
                            <td><span class="badge badge-soft-secondary">{{ $warehouse->code }}</span></td>
                            <td class="small">
                                <div>{{ $warehouse->phone ?? '—' }}</div>
                                <div class="text-secondary">{{ $warehouse->email ?? '' }}</div>
                            </td>
                            <td class="text-end">{{ number_format($warehouse->stocks_count) }}</td>
                            <td class="text-end fw-semibold">{{ number_format((float) $warehouse->total_units, 2) }}</td>
                            <td>
                                @if ($warehouse->is_default)
                                    <span class="badge badge-soft-primary"><i class="bi bi-star-fill me-1"></i> Default</span>
                                @else
                                    <span class="text-secondary small">—</span>
                                @endif
                            </td>
                            <td><x-status-badge :status="$warehouse->status" /></td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('inventory.index', ['warehouse' => $warehouse->id]) }}" class="btn btn-light" title="View stock"><i class="bi bi-stack"></i></a>
                                    @can('warehouses.manage')
                                        <a href="{{ route('warehouses.edit', $warehouse) }}" class="btn btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" action="{{ route('warehouses.destroy', $warehouse) }}" data-confirm="Delete {{ $warehouse->name }}? Warehouses with stock or history cannot be deleted.">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-light text-danger" @disabled($warehouse->is_default)><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-empty-state icon="bi-buildings" title="No warehouses" message="Add your first warehouse to begin tracking stock." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($warehouses->hasPages())<div class="card-body border-top">{{ $warehouses->links() }}</div>@endif
    </div>
@endsection
