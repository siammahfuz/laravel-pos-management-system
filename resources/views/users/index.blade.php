@extends('layouts.app')
@section('title', 'Users')

@section('content')
    <x-page-header title="Users" subtitle="Staff accounts, roles and access status">
        <x-slot:actions>
            @can('users.create')
                <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Add User</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Name, email, phone or username">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select">
                        <option value="">All roles</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->name }}" @selected(request('role') === $role->name)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('users.index') }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Phone</th>
                        <th>Last Login</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" width="36" height="36" class="rounded-circle" style="object-fit:cover;">
                                    <div>
                                        <div class="fw-semibold">{{ $user->name }} @if ($user->id === auth()->id())<span class="badge badge-soft-primary ms-1">You</span>@endif</div>
                                        <div class="text-secondary" style="font-size:.72rem;">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-soft-primary">{{ $user->primaryRole() }}</span></td>
                            <td class="small">{{ $user->phone ?? '—' }}</td>
                            <td class="small text-secondary">{{ $user->last_login_at?->format('d M Y H:i') ?? 'Never' }}</td>
                            <td><x-status-badge :status="$user->status" /></td>
                            <td>
                                <div class="table-actions">
                                    @can('users.edit')
                                        <a href="{{ route('users.edit', $user) }}" class="btn btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" action="{{ route('users.toggle-status', $user) }}">
                                            @csrf
                                            <button class="btn btn-light" title="{{ $user->status === 'active' ? 'Deactivate' : 'Activate' }}" @disabled($user->id === auth()->id())>
                                                <i class="bi {{ $user->status === 'active' ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                            </button>
                                        </form>
                                    @endcan
                                    @can('users.delete')
                                        <form method="POST" action="{{ route('users.destroy', $user) }}" data-confirm="Archive {{ $user->name }}? They will lose access immediately.">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-light text-danger" @disabled($user->id === auth()->id())><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty-state icon="bi-people" title="No users found" message="Adjust your filters or add a new staff account." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())<div class="card-body border-top">{{ $users->links() }}</div>@endif
    </div>
@endsection
