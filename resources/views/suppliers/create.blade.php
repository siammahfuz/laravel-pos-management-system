@extends('layouts.app')
@section('title', 'Add Supplier')

@section('content')
    <x-page-header title="Add Supplier" :breadcrumbs="['Suppliers' => route('suppliers.index'), 'Create' => '#']" />
    @include('suppliers._form', ['supplier' => null])
@endsection
