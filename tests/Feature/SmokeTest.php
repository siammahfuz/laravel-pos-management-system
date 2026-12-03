<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_pages_render(): void
    {
        $admin = User::where('email', 'admin@pos.test')->firstOrFail();

        $pages = [
            '/dashboard',
            '/activity-logs',
            '/brands',
            '/cash-registers',
            '/categories',
            '/customers',
            '/customers/create',
            '/expense-categories',
            '/expenses',
            '/expenses/create',
            '/incomes',
            '/incomes/create',
            '/inventory',
            '/inventory/adjust',
            '/inventory/movements',
            '/payment-methods',
            '/pos',
            '/product-types',
            '/products',
            '/products/create',
            '/profile',
            '/purchase-returns',
            '/purchase-returns/create',
            '/purchases',
            '/purchases/create',
            '/reports',
            '/roles',
            '/roles/create',
            '/sale-returns',
            '/sale-returns/create',
            '/sales',
            '/search',
            '/settings',
            '/stock-transfers',
            '/stock-transfers/create',
            '/suppliers',
            '/suppliers/create',
            '/units',
            '/users',
            '/users/create',
            '/warehouses',
            '/warehouses/create',
        ];

        foreach ($pages as $page) {
            $response = $this->actingAs($admin)->get($page);
            $exception = $response->exception ? ' :: '.get_class($response->exception).' :: '.$response->exception->getMessage() : '';
            $this->assertTrue(
                in_array($response->getStatusCode(), [200, 302], true),
                "Page {$page} returned HTTP {$response->getStatusCode()}{$exception}"
            );
        }
    }
}
