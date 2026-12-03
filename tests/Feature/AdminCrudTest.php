<?php

namespace Tests\Feature;

use App\Models\ExpenseCategory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@pos.test')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_category_can_be_created(): void
    {
        $this->post(route('categories.store'), [
            'name' => 'Seasonal Offers',
            'status' => 'active',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', ['name' => 'Seasonal Offers']);
    }

    public function test_expense_category_can_be_created(): void
    {
        $this->post(route('expense-categories.store'), [
            'name' => 'Rent',
            'description' => 'Monthly shop rent',
            'status' => 'active',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('expense_categories', ['name' => 'Rent']);
    }

    public function test_payment_method_can_be_created(): void
    {
        $this->post(route('payment-methods.store'), [
            'name' => 'bKash',
            'code' => 'bkash',
            'is_cash' => 0,
            'status' => 'active',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payment_methods', ['code' => 'bkash']);
    }

    public function test_warehouse_can_be_created(): void
    {
        $this->post(route('warehouses.store'), [
            'name' => 'Branch Warehouse',
            'code' => 'WH-BR',
            'status' => 'active',
        ])->assertRedirect(route('warehouses.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('warehouses', ['code' => 'WH-BR']);
    }

    public function test_expense_can_be_recorded(): void
    {
        $category = ExpenseCategory::create(['name' => 'Utilities', 'status' => 'active']);

        $this->post(route('expenses.store'), [
            'expense_category_id' => $category->id,
            'amount' => 250.50,
            'expense_date' => '2026-01-15',
            'note' => 'Electricity bill',
            'client_token' => 'expense-token-12345',
        ])->assertRedirect(route('expenses.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('expenses', ['amount' => 250.50, 'client_token' => 'expense-token-12345']);
    }

    public function test_income_can_be_recorded(): void
    {
        $this->post(route('incomes.store'), [
            'source' => 'Scrap sale',
            'amount' => 99.99,
            'income_date' => '2026-01-15',
        ])->assertRedirect(route('incomes.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('incomes', ['source' => 'Scrap sale', 'amount' => 99.99]);
    }

    public function test_user_can_be_created_with_role(): void
    {
        $this->post(route('users.store'), [
            'name' => 'New Cashier',
            'email' => 'new.cashier@pos.test',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'role' => 'Cashier',
            'status' => 'active',
        ])->assertRedirect(route('users.index'))->assertSessionHasNoErrors();

        $user = User::where('email', 'new.cashier@pos.test')->firstOrFail();
        $this->assertTrue($user->hasRole('Cashier'));
    }

    public function test_role_can_be_created_with_permissions(): void
    {
        $this->post(route('roles.store'), [
            'name' => 'Auditor',
            'permissions' => ['dashboard.view', 'reports.view'],
        ])->assertRedirect(route('roles.index'))->assertSessionHasNoErrors();

        $role = Role::where('name', 'Auditor')->firstOrFail();
        $this->assertTrue($role->hasPermissionTo('reports.view'));
    }
}
