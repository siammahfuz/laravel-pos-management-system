@extends('layouts.app')
@section('title', 'Roles & Permissions')

@section('content')
    <x-page-header title="Roles & Permissions" subtitle="Define what each role can see and do">
        <x-slot:actions>
            @can('roles.manage')
                <a href="{{ route('roles.create') }}" class="btn btn-primary"><i class="bi bi-shield-plus me-1"></i> Add Role</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th class="text-end">Users</th>
                        <th class="text-end">Permissions</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roles as $role)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $role->name }}</div>
                                @if ($role->name === 'Super Admin')
                                    <span class="badge badge-soft-dark">Full system access</span>
                                @endif
                            </td>
                            <td class="text-end">{{ number_format($role->users_count) }}</td>
                            <td class="text-end">
                                @if ($role->name === 'Super Admin')
                                    <span class="badge badge-soft-primary">All permissions</span>
                                @else
                                    {{ number_format($role->permissions_count) }}
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    @can('roles.manage')
                                        <a href="{{ route('roles.edit', $role) }}" class="btn btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" action="{{ route('roles.destroy', $role) }}" data-confirm="Delete role {{ $role->name }}? Users must be reassigned first.">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-light text-danger" @disabled($role->name === 'Super Admin' || $role->users_count > 0)><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty-state icon="bi-shield-lock" title="No roles" message="Create a role to group permissions for your staff." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
