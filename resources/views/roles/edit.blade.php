@extends('layouts.app')
@section('title', 'Edit Role')

@section('content')
    <x-page-header title="Edit Role" :subtitle="$role->name" :breadcrumbs="['Roles' => route('roles.index'), 'Edit' => '#']" />
    @include('roles._form', ['role' => $role, 'permissions' => $permissions])
@endsection
