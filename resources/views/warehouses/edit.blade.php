@extends('layouts.app')
@section('title', 'Edit Warehouse')

@section('content')
    <x-page-header title="Edit Warehouse" :subtitle="$warehouse->name" :breadcrumbs="['Warehouses' => route('warehouses.index'), 'Edit' => '#']" />
    @include('warehouses._form', ['warehouse' => $warehouse])
@endsection
