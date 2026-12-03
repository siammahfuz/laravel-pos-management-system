@extends('layouts.app')
@section('title', 'Add User')

@section('content')
    <x-page-header title="Add User" subtitle="Create a staff account and assign a role" :breadcrumbs="['Users' => route('users.index'), 'Create' => '#']" />
    @include('users._form', ['user' => null])
@endsection
