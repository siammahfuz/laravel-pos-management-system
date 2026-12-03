@extends('layouts.app')
@section('title', 'Edit Supplier')

@section('content')
    <x-page-header title="Edit Supplier" :subtitle="$supplier->name" :breadcrumbs="['Suppliers' => route('suppliers.index'), 'Edit' => '#']" />
    @include('suppliers._form', ['supplier' => $supplier])
@endsection
