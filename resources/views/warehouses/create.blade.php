@extends('layouts.app')
@section('title', 'Add Warehouse')

@section('content')
    <x-page-header title="Add Warehouse" :breadcrumbs="['Warehouses' => route('warehouses.index'), 'Create' => '#']" />
    @include('warehouses._form', ['warehouse' => null])
@endsection
