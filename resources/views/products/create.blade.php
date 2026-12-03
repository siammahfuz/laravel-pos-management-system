@extends('layouts.app')
@section('title', 'Add Product')

@section('content')
    <x-page-header title="Add Product" subtitle="Create a new catalogue item" :breadcrumbs="['Products' => route('products.index'), 'Create' => '#']" />

    @include('products._form', ['product' => null])
@endsection
