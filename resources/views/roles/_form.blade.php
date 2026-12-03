@props(['role' => null, 'permissions' => []])

@php
    $selected = old('permissions', $role?->permissions->pluck('name')->all() ?? []);
    $isSuperAdmin = $role?->name === 'Super Admin';
@endphp

<form method="POST" action="{{ $role ? route('roles.update', $role) : route('roles.store') }}" data-loading>
    @csrf
    @if ($role) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">Role Details</div>
                <div class="card-body">
                    <label class="form-label">Role Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $role?->name) }}" class="form-control @error('name') is-invalid @enderror" required @readonly($isSuperAdmin)>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if ($isSuperAdmin)
                        <div class="form-text">The Super Admin role always has full access and cannot be renamed.</div>
                    @endif

                    @if ($role)
                        <hr>
                        <div class="d-flex justify-content-between small"><span class="text-secondary">Assigned users</span><span class="fw-semibold">{{ $role->users->count() }}</span></div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-body d-grid gap-2">
                    <button class="btn btn-primary btn-lg" @disabled($isSuperAdmin)><i class="bi bi-check2 me-1"></i> {{ $role ? 'Update Role' : 'Create Role' }}</button>
                    <a href="{{ route('roles.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-key me-1 text-primary"></i> Permissions</span>
                    @unless ($isSuperAdmin)
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-light" id="selectAllPerms">Select all</button>
                            <button type="button" class="btn btn-sm btn-light" id="clearAllPerms">Clear</button>
                        </div>
                    @endunless
                </div>
                <div class="card-body">
                    @if ($isSuperAdmin)
                        <div class="alert alert-primary small mb-0"><i class="bi bi-shield-check me-1"></i> Super Admin bypasses every permission check and always has full access.</div>
                    @else
                        <div class="row g-3">
                            @foreach ($permissions as $module => $names)
                                <div class="col-md-6">
                                    <div class="border rounded-3 p-3 h-100">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="fw-semibold text-capitalize">{{ str_replace(['-', '_'], ' ', $module) }}</span>
                                            <input type="checkbox" class="form-check-input module-toggle" data-module="{{ $module }}" title="Toggle module">
                                        </div>
                                        @foreach ($names as $permission)
                                            <div class="form-check">
                                                <input class="form-check-input permission-checkbox" type="checkbox" name="permissions[]" value="{{ $permission }}"
                                                       id="perm-{{ $module }}-{{ $loop->index }}" data-module="{{ $module }}"
                                                       @checked(in_array($permission, $selected, true))>
                                                <label class="form-check-label small" for="perm-{{ $module }}-{{ $loop->index }}">
                                                    {{ ucfirst(str_replace(['.', '_', '-'], [' · ', ' ', ' '], \Illuminate\Support\Str::after($permission, '.'))) }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
    @unless ($isSuperAdmin ?? false)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const boxes = () => [...document.querySelectorAll('.permission-checkbox')];

                document.getElementById('selectAllPerms')?.addEventListener('click', () => boxes().forEach((box) => box.checked = true));
                document.getElementById('clearAllPerms')?.addEventListener('click', () => boxes().forEach((box) => box.checked = false));

                document.querySelectorAll('.module-toggle').forEach((toggle) => {
                    const module = toggle.dataset.module;
                    const group = () => boxes().filter((box) => box.dataset.module === module);
                    toggle.checked = group().every((box) => box.checked);
                    toggle.addEventListener('change', () => group().forEach((box) => box.checked = toggle.checked));
                });
            });
        </script>
    @endunless
@endpush
