@extends('layouts.app')
@section('title', 'Barcode — '.$product->name)

@section('content')
    <x-page-header :title="'Barcode / QR — '.$product->name" :breadcrumbs="['Products' => route('products.index'), 'Barcode' => '#']">
        <x-slot:actions>
            <button class="btn btn-primary" data-print><i class="bi bi-printer me-1"></i> Print</button>
        </x-slot:actions>
    </x-page-header>

    <div class="card print-area" style="max-width:640px;">
        <div class="card-body text-center">
            <h2 class="h5 mb-0">{{ $product->name }}</h2>
            <div class="text-secondary small mb-2">{{ money((float) $product->selling_price) }} · {{ $product->sku }}</div>

            <div class="p-3 bg-white d-inline-block border rounded-3 mb-3">
                {!! $barcodeSvg !!}
            </div>

            <div class="row justify-content-center">
                <div class="col-auto">
                    <div class="p-2 bg-white border rounded-3 d-inline-block">{!! $qrSvg !!}</div>
                    <div class="small text-secondary mt-1">Scan for product code</div>
                </div>
            </div>

            <div class="mt-3 small"><strong>{{ $product->barcode ?: $product->sku }}</strong></div>
        </div>
    </div>
@endsection

@push('head')
    <style>@media print { .print-area { border: 0 !important; } }</style>
@endpush
