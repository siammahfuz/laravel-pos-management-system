<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('roles.index', [
            'roles' => Role::withCount(['users', 'permissions'])->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('roles.create', ['permissions' => $this->groupedPermissions()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,name'],
        ]);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($data['permissions'] ?? []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        ActivityLog::record('create', 'roles', "Created role {$role->name}", $role);

        return redirect()->route('roles.index')->with('success', 'Role created successfully.');
    }

    public function edit(Role $role): View
    {
        return view('roles.edit', [
            'role' => $role->load('permissions'),
            'permissions' => $this->groupedPermissions(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name,'.$role->id],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,name'],
        ]);

        if ($role->name === 'Super Admin' && $data['name'] !== 'Super Admin') {
            return back()->with('error', 'The Super Admin role cannot be renamed.');
        }

        $role->update(['name' => $data['name']]);

        if ($role->name !== 'Super Admin') {
            $role->syncPermissions($data['permissions'] ?? []);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        ActivityLog::record('update', 'roles', "Updated role {$role->name}", $role);

        return redirect()->route('roles.index')->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->name === 'Super Admin') {
            return back()->with('error', 'The Super Admin role cannot be deleted.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'Reassign users before deleting this role.');
        }

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        ActivityLog::record('delete', 'roles', "Deleted role {$role->name}");

        return redirect()->route('roles.index')->with('success', 'Role deleted successfully.');
    }

    /**
     * Group permissions by module prefix for readable checkbox groups.
     */
    private function groupedPermissions(): array
    {
        return Permission::orderBy('name')->get()
            ->groupBy(fn ($permission) => explode('.', $permission->name)[0])
            ->map(fn ($items) => $items->pluck('name')->all())
            ->all();
    }
}
