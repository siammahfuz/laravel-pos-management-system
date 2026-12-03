@extends('layouts.app')
@section('title', 'Activity Logs')

@section('content')
    <x-page-header title="Activity Logs" subtitle="Security and audit trail of every important action" />

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Action, module or description">
                </div>
                <div class="col-md-2">
                    <label class="form-label">User</label>
                    <select name="user" class="form-select">
                        <option value="">All users</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected((int) request('user') === $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Module</label>
                    <select name="module" class="form-select">
                        <option value="">All modules</option>
                        @foreach ($modules as $module)
                            <option value="{{ $module }}" @selected(request('module') === $module)>{{ ucfirst(str_replace('-', ' ', $module)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
                <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
                <div class="col-md-1 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Date</th><th>User</th><th>Action</th><th>Module</th><th>Description</th><th>IP Address</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="small text-secondary">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td>
                                <div class="fw-semibold small">{{ $log->user?->name ?? 'System' }}</div>
                            </td>
                            <td><span class="badge badge-soft-primary">{{ ucfirst($log->action) }}</span></td>
                            <td class="small">{{ ucfirst(str_replace('-', ' ', $log->module ?? '—')) }}</td>
                            <td class="small">{{ $log->description }}</td>
                            <td class="small text-secondary">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty-state icon="bi-clock-history" title="No activity logs" message="Actions performed in the system appear here." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())<div class="card-body border-top">{{ $logs->links() }}</div>@endif
    </div>
@endsection
