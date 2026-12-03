@props(['status'])

@php
    $map = [
        'paid' => 'success', 'completed' => 'success', 'active' => 'success', 'received' => 'success',
        'partial' => 'warning', 'pending' => 'warning', 'returned' => 'warning', 'low' => 'warning',
        'unpaid' => 'danger', 'cancelled' => 'danger', 'inactive' => 'danger', 'out' => 'danger',
        'open' => 'info', 'closed' => 'secondary', 'draft' => 'secondary',
    ];
    $tone = $map[$status] ?? 'secondary';
@endphp

<span class="badge badge-soft-{{ $tone }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</span>
