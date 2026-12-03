@extends('layouts.app')
@section('title', 'Add Expense')

@section('content')
    <x-page-header title="Add Expense" subtitle="Record an operating cost" :breadcrumbs="['Expenses' => route('expenses.index'), 'Create' => '#']" />
    @include('expenses._form', ['expense' => null])
@endsection
