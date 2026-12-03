@extends('layouts.app')
@section('title', 'Add Customer')

@section('content')
    <x-page-header title="Add Customer" :breadcrumbs="['Customers' => route('customers.index'), 'Create' => '#']" />
    @include('customers._form', ['customer' => null])
@endsection
