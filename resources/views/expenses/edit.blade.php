@extends('layouts.app')
@section('title', 'Edit Expense')

@section('content')
    <x-page-header title="Edit Expense" :subtitle="$expense->reference_no" :breadcrumbs="['Expenses' => route('expenses.index'), 'Edit' => '#']" />
    @include('expenses._form', ['expense' => $expense])
@endsection
