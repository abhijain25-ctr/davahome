<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthenticationAndRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    #[Test]
    public function login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('DAVAHOME');
        $response->assertSee('THE GENERIC PHARMACY');
        $response->assertSee('Forgot Password? (Admin Only)');
        $response->assertDontSee('Register');
        $response->assertDontSee('Sign Up');
        $response->assertDontSee('Remember Me');
    }

    #[Test]
    public function admin_can_authenticate_and_access_dashboard(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
    }

    #[Test]
    public function pharmacist_can_authenticate_and_access_dashboard(): void
    {
        $response = $this->post('/login', [
            'login' => 'pharmacist',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
    }

    #[Test]
    public function admin_has_access_to_users_and_settings(): void
    {
        $admin = User::where('username', 'admin')->first();

        $response = $this->actingAs($admin)->get('/users');
        $response->assertStatus(200);

        $responseSettings = $this->actingAs($admin)->get('/settings');
        $responseSettings->assertStatus(200);

        $responsePurchase = $this->actingAs($admin)->get('/purchase');
        $responsePurchase->assertStatus(200);
    }

    #[Test]
    public function pharmacist_is_restricted_from_users_and_settings_and_purchase(): void
    {
        $pharmacist = User::where('username', 'pharmacist')->first();

        $responseUsers = $this->actingAs($pharmacist)->get('/users');
        $responseUsers->assertStatus(403);

        $responseSettings = $this->actingAs($pharmacist)->get('/settings');
        $responseSettings->assertStatus(403);

        $responsePurchase = $this->actingAs($pharmacist)->get('/purchase');
        $responsePurchase->assertStatus(403);
    }

    #[Test]
    public function pharmacist_can_access_billing_and_inventory_and_reports(): void
    {
        $pharmacist = User::where('username', 'pharmacist')->first();

        $responseBilling = $this->actingAs($pharmacist)->get('/billing');
        $responseBilling->assertStatus(200);

        $responseInventory = $this->actingAs($pharmacist)->get('/inventory');
        $responseInventory->assertStatus(200);
        $responseInventory->assertSee('Read-Only Mode');

        $responseReports = $this->actingAs($pharmacist)->get('/reports');
        $responseReports->assertStatus(200);
        $responseReports->assertSee('Profit Columns Hidden');
    }
}
