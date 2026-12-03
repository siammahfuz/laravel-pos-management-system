@extends('layouts.app')
@section('title', 'Return '.$return->return_no)

@section('content')
    <x-page-header :title="'Return '.$return->return_no" :subtitle="$return->return_date?->format('l, d F Y — H:i')" :breadcrumbs="['Sales Returns' => route('sale-returns.index'), 'Details' => '#']">
        <x-slot:actions>
            <a href="{{ route('sale-returns.index') }}" class="btn btn-light">Back</a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Returned Items</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Product</th><th class="text-end">Quantity</th><th class="text-end">Unit Refund</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                            @foreach ($return->items as $item)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $item->product?->name }}</div>
                                        <div class="text-secondary" style="font-size:.72rem;">{{ $item->product?->sku }}</div>
                                    </td>
                                    <td class="text-end">{{ number_format((float) $item->quantity, 2) }}</td>
                                    <td class="text-end">{{ money((float) $item->unit_price) }}</td>
                                    <td class="text-end fw-semibold">{{ money((float) $item->total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-top"><td colspan="3" class="text-end fw-bold">Refund Amount</td><td class="text-end fw-bold">{{ money((float) $return->refund_amount) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">Return Details</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><td class="text-secondary">Invoice</td><td class="text-end">@can('sales.view')<a href="{{ route('sales.show', $return->sale) }}">{{ $return->sale?->invoice_no }}</a>@else{{ $return->sale?->invoice_no }}@endcan</td></tr>
                        <tr><td class="text-secondary">Customer</td><td class="text-end">{{ $return->customer?->name ?? 'Walk-in' }}</td></tr>
                        <tr><td class="text-secondary">Warehouse</td><td class="text-end">{{ $return->warehouse?->name }}</td></tr>
                        <tr><td class="text-secondary">Refund Method</td><td class="text-end">{{ ucfirst(str_replace('_', ' ', $return->refund_method)) }}</td></tr>
                        <tr><td class="text-secondary">Processed By</td><td class="text-end">{{ $return->user?->name }}</td></tr>
                        <tr><td class="text-secondary">Status</td><td class="text-end"><x-status-badge :status="$return->status" /></td></tr>
                    </table>
                    @if ($return->reason)
                        <hr><p class="small text-secondary mb-0"><strong>Reason:</strong> {{ $return->reason }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
