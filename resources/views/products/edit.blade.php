@extends('layouts.app')
@section('title', 'Edit Product')

@section('content')
    <x-page-header title="Edit Product" :subtitle="$product->name" :breadcrumbs="['Products' => route('products.index'), 'Edit' => '#']" />

    @include('products._form', ['product' => $product])
@endsection
