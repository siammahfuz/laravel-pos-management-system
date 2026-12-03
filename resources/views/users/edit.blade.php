@extends('layouts.app')
@section('title', 'Edit User')

@section('content')
    <x-page-header title="Edit User" :subtitle="$user->name" :breadcrumbs="['Users' => route('users.index'), 'Edit' => '#']" />
    @include('users._form', ['user' => $user])
@endsection
