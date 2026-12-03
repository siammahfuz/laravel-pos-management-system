@extends('layouts.app')
@section('title', 'Edit Customer')

@section('content')
    <x-page-header title="Edit Customer" :subtitle="$customer->name" :breadcrumbs="['Customers' => route('customers.index'), 'Edit' => '#']" />
    @include('customers._form', ['customer' => $customer])
@endsection
