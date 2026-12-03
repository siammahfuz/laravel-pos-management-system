<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',
            'users.view', 'users.create', 'users.edit', 'users.delete',
            'roles.view', 'roles.manage',
            'products.view', 'products.create', 'products.edit', 'products.delete', 'products.import', 'products.export',
            'categories.manage', 'brands.manage', 'units.manage', 'product-types.manage',
            'customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.payments',
            'suppliers.view', 'suppliers.create', 'suppliers.edit', 'suppliers.delete', 'suppliers.payments',
            'purchases.view', 'purchases.create', 'purchases.delete', 'purchases.payments', 'purchases.returns',
            'sales.view', 'sales.create', 'sales.cancel', 'sales.payments', 'sales.returns',
            'pos.access',
            'inventory.view', 'inventory.adjust', 'inventory.transfer', 'inventory.approve', 'warehouses.manage',
            'expenses.view', 'expenses.create', 'expenses.delete', 'expense-categories.manage',
            'incomes.view', 'incomes.create', 'incomes.delete',
            'cash-register.view', 'cash-register.manage', 'payment-methods.manage',
            'reports.view',
            'settings.manage', 'activity-logs.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $all = $permissions;

        $roles = [
            'Super Admin' => $all,
            'Admin' => array_values(array_diff($all, ['roles.manage'])),
            'Manager' => [
                'dashboard.view', 'products.view', 'products.create', 'products.edit', 'products.import', 'products.export',
                'categories.manage', 'brands.manage', 'units.manage', 'product-types.manage',
                'customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.payments',
                'suppliers.view', 'suppliers.create', 'suppliers.edit', 'suppliers.payments',
                'purchases.view', 'purchases.create', 'purchases.payments', 'purchases.returns',
                'sales.view', 'sales.create', 'sales.cancel', 'sales.payments', 'sales.returns', 'pos.access',
                'inventory.view', 'inventory.adjust', 'inventory.transfer', 'inventory.approve',
                'expenses.view', 'expenses.create', 'incomes.view', 'incomes.create',
                'cash-register.view', 'cash-register.manage', 'reports.view',
            ],
            'Cashier' => [
                'dashboard.view', 'pos.access', 'sales.view', 'sales.create',
                'customers.view', 'customers.create', 'customers.edit',
                'products.view', 'cash-register.view', 'cash-register.manage',
            ],
            'Inventory Manager' => [
                'dashboard.view', 'products.view', 'products.create', 'products.edit', 'products.delete',
                'products.import', 'products.export', 'categories.manage', 'brands.manage', 'units.manage',
                'product-types.manage', 'inventory.view', 'inventory.adjust', 'inventory.transfer',
                'inventory.approve', 'warehouses.manage', 'purchases.view', 'purchases.create',
                'suppliers.view', 'suppliers.create', 'suppliers.edit', 'reports.view',
            ],
            'Accountant' => [
                'dashboard.view', 'sales.view', 'purchases.view',
                'customers.view', 'customers.payments', 'suppliers.view', 'suppliers.payments',
                'expenses.view', 'expenses.create', 'expenses.delete', 'expense-categories.manage',
                'incomes.view', 'incomes.create', 'incomes.delete',
                'cash-register.view', 'cash-register.manage', 'reports.view',
            ],
        ];

        foreach ($roles as $name => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            $role->syncPermissions($rolePermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
