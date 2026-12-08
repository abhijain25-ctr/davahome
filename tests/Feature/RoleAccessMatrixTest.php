<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $pharmacist;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'System Admin',
            'email' => 'admin@davahome.com',
            'phone' => '9876543210',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->pharmacist = User::create([
            'name' => 'Lead Pharmacist',
            'email' => 'pharmacist@davahome.com',
            'phone' => '9876543211',
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'status' => 'active',
        ]);
    }

    /** @test */
    public function test_admin_has_full_access_to_all_modules()
    {
        $this->actingAs($this->admin);

        $routes = [
            '/dashboard',
            '/billing',
            '/billing/history',
            '/billing/saved',
            '/masters/customers',
            '/masters/doctors',
            '/shortbook',
            '/inventory',
            '/reports/expiry',
            '/reports/stock',
            '/reports/inactive-customers',
            '/purchase',
            '/masters/products',
            '/masters/companies',
            '/masters/suppliers',
            '/users',
            '/settings',
        ];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $response->assertStatus(200);
        }
    }

    /** @test */
    public function test_pharmacist_can_access_allowed_operational_modules()
    {
        $this->actingAs($this->pharmacist);

        $allowedRoutes = [
            '/dashboard',
            '/billing',
            '/billing/history',
            '/billing/saved',
            '/masters/customers',
            '/masters/doctors',
            '/shortbook',
            '/inventory',
            '/reports/expiry',
            '/reports/stock',
            '/reports/inactive-customers',
        ];

        foreach ($allowedRoutes as $route) {
            $response = $this->get($route);
            $response->assertStatus(200);
        }
    }

    /** @test */
    public function test_pharmacist_is_forbidden_from_admin_only_modules()
    {
        $this->actingAs($this->pharmacist);

        $adminOnlyRoutes = [
            '/purchase',
            '/masters/products',
            '/masters/companies',
            '/masters/suppliers',
            '/users',
            '/settings',
        ];

        foreach ($adminOnlyRoutes as $route) {
            $response = $this->get($route);
            $response->assertStatus(403);
        }
    }

    /** @test */
    public function test_pharmacist_cannot_post_stock_adjustment()
    {
        $this->actingAs($this->pharmacist);

        $response = $this->post('/inventory/adjust', [
            'batch_id' => 1,
            'type' => 'Add',
            'quantity' => 5,
            'reason' => 'Test',
        ]);

        $response->assertStatus(403);
    }
}
