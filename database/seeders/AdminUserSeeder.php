<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('SEED_ADMIN_PASSWORD', 'Admin@12345');

        $users = [
            ['name' => 'Super Admin', 'username' => 'admin', 'email' => 'admin@pos.test', 'role' => 'Super Admin'],
            ['name' => 'Store Manager', 'username' => 'manager', 'email' => 'manager@pos.test', 'role' => 'Manager'],
            ['name' => 'Front Cashier', 'username' => 'cashier', 'email' => 'cashier@pos.test', 'role' => 'Cashier'],
            ['name' => 'Inventory Manager', 'username' => 'inventory', 'email' => 'inventory@pos.test', 'role' => 'Inventory Manager'],
            ['name' => 'Accountant', 'username' => 'accountant', 'email' => 'accountant@pos.test', 'role' => 'Accountant'],
            ['name' => 'Administrator', 'username' => 'administrator', 'email' => 'administrator@pos.test', 'role' => 'Admin'],
        ];

        foreach ($users as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'username' => $data['username'],
                    'phone' => '+880 1700-000000',
                    'password' => Hash::make($password),
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );

            if (! $user->hasRole($data['role'])) {
                $user->assignRole(Role::findByName($data['role'], 'web'));
            }
        }
    }
}
