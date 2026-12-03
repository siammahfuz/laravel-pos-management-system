@extends('layouts.app')
@section('title', 'Add Role')

@section('content')
    <x-page-header title="Add Role" subtitle="Create a role and choose its permissions" :breadcrumbs="['Roles' => route('roles.index'), 'Create' => '#']" />
    @include('roles._form', ['role' => null, 'permissions' => $permissions])
@endsection
