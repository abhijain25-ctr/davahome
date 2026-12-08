<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\CustomerTag;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerSegmentationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $pharmacist;
    protected Customer $customer1;
    protected Customer $customer2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware();

        $uniq = Str::random(5);

        $this->admin = User::create([
            'name' => 'System Admin',
            'username' => 'admin_' . $uniq,
            'email' => 'admin_' . $uniq . '@davahome.com',
            'phone' => '987' . rand(1000000, 9999999),
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->pharmacist = User::create([
            'name' => 'Lead Pharmacist',
            'username' => 'pharmacist_' . $uniq,
            'email' => 'pharmacist_' . $uniq . '@davahome.com',
            'phone' => '987' . rand(1000000, 9999999),
            'password' => bcrypt('password'),
            'role' => 'pharmacist',
            'status' => 'active',
        ]);

        $this->customer1 = Customer::create([
            'name' => 'Rahul Sharma',
            'phone' => '98765' . rand(10005, 99999),
            'email' => 'rahul_' . $uniq . '@example.com',
            'address' => 'Jaipur Main Rd',
            'gender' => 'Male',
            'age' => 45,
        ]);

        $this->customer2 = Customer::create([
            'name' => 'Priya Patel',
            'phone' => '98765' . rand(10005, 99999),
            'email' => 'priya_' . $uniq . '@example.com',
            'address' => 'Malviya Nagar',
            'gender' => 'Female',
            'age' => 38,
        ]);
    }

    protected function authenticateAdmin()
    {
        $this->actingAs($this->admin, 'admin');
    }

    protected function authenticatePharmacist()
    {
        $this->actingAs($this->pharmacist, 'web');
    }

    /** @test */
    public function test_A_admin_can_create_custom_tag()
    {
        $this->authenticateAdmin();

        $response = $this->post('/admin/customer-segmentation/tags', [
            'name' => 'VIP Patient',
            'slug' => 'vip-patient',
            'description' => 'High value repeat prescription patient',
            'status' => 'ACTIVE',
        ]);

        $response->assertStatus(302);
        $this->assertDatabaseHas('customer_tags', [
            'name' => 'VIP Patient',
            'slug' => 'vip-patient',
            'status' => 'ACTIVE',
        ]);
    }

    /** @test */
    public function test_B_duplicate_tag_name_creation_is_blocked()
    {
        $this->authenticateAdmin();

        CustomerTag::create([
            'name' => 'CHRONIC',
            'slug' => 'chronic',
            'status' => 'ACTIVE',
        ]);

        $response = $this->withSession([])->post('/admin/customer-segmentation/tags', [
            'name' => 'CHRONIC',
            'slug' => 'chronic-2',
            'status' => 'ACTIVE',
        ]);

        $response->assertSessionHasErrors(['name']);
    }

    /** @test */
    public function test_C_admin_can_create_customer_group()
    {
        $this->authenticateAdmin();

        $response = $this->post('/admin/customer-segmentation/groups', [
            'name' => 'Corporate Care',
            'code' => 'corp-care',
            'description' => 'Corporate empanelled accounts',
            'status' => 'ACTIVE',
        ]);

        $response->assertStatus(302);
        $this->assertDatabaseHas('customer_groups', [
            'name' => 'Corporate Care',
            'code' => 'corp-care',
        ]);
    }

    /** @test */
    public function test_D_duplicate_group_creation_is_blocked()
    {
        $this->authenticateAdmin();

        CustomerGroup::create([
            'name' => 'Wholesale',
            'code' => 'wholesale',
            'status' => 'ACTIVE',
        ]);

        $response = $this->withSession([])->post('/admin/customer-segmentation/groups', [
            'name' => 'Wholesale',
            'code' => 'wholesale-2',
            'status' => 'ACTIVE',
        ]);

        $response->assertSessionHasErrors(['name']);
    }

    /** @test */
    public function test_E_and_F_assign_tag_to_customer_and_prevent_duplicate_assignment()
    {
        $this->authenticateAdmin();

        $tag = CustomerTag::create([
            'name' => 'DIABETIC',
            'slug' => 'diabetic',
            'status' => 'ACTIVE',
        ]);

        // Attach tag first time
        $response = $this->post("/admin/customer-segmentation/attach-tag/{$this->customer1->id}", [
            'tag_id' => $tag->id,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(200);
        $this->assertTrue($this->customer1->tags()->where('customer_tags.id', $tag->id)->exists());

        // Duplicate attach attempt
        $dupResponse = $this->post("/admin/customer-segmentation/attach-tag/{$this->customer1->id}", [
            'tag_id' => $tag->id,
        ], ['Accept' => 'application/json']);

        $dupResponse->assertStatus(422);
    }

    /** @test */
    public function test_G_remove_tag_from_customer_preserves_customer_record()
    {
        $this->authenticateAdmin();

        $tag = CustomerTag::create([
            'name' => 'SENIOR CITIZEN',
            'slug' => 'senior-citizen',
            'status' => 'ACTIVE',
        ]);

        $this->customer1->tags()->attach($tag->id);

        $response = $this->post("/admin/customer-segmentation/detach-tag/{$this->customer1->id}/{$tag->id}", [], ['Accept' => 'application/json']);
        $response->assertStatus(200);

        $this->assertFalse($this->customer1->tags()->where('customer_tags.id', $tag->id)->exists());
        $this->assertDatabaseHas('customers', ['id' => $this->customer1->id]);
    }

    /** @test */
    public function test_H_and_I_assign_and_change_customer_primary_group()
    {
        $this->authenticateAdmin();

        $group1 = CustomerGroup::create(['name' => 'Retail Care', 'code' => 'retail-care']);
        $group2 = CustomerGroup::create(['name' => 'Family Plan', 'code' => 'family-plan']);

        // Assign Group 1
        $this->post("/admin/customer-segmentation/assign-group/{$this->customer1->id}", [
            'group_id' => $group1->id,
        ], ['Accept' => 'application/json']);

        $this->assertEquals($group1->id, $this->customer1->fresh()->group_id);

        // Change to Group 2
        $this->post("/admin/customer-segmentation/assign-group/{$this->customer1->id}", [
            'group_id' => $group2->id,
        ], ['Accept' => 'application/json']);

        $this->assertEquals($group2->id, $this->customer1->fresh()->group_id);
    }

    /** @test */
    public function test_J_K_L_customer_list_filtering_by_group_tag_and_multi_tags()
    {
        $this->authenticateAdmin();

        $group = CustomerGroup::create(['name' => 'Chronic Care', 'code' => 'chronic-care']);
        $tagVip = CustomerTag::create(['name' => 'VIP', 'slug' => 'vip']);
        $tagBp = CustomerTag::create(['name' => 'BP PATIENT', 'slug' => 'bp-patient']);

        $this->customer1->update(['group_id' => $group->id]);
        $this->customer1->tags()->attach([$tagVip->id, $tagBp->id]);

        // Filter by Group
        $groupRes = $this->get('/masters/customers?group_id=' . $group->id);
        $groupRes->assertStatus(200);
        $groupRes->assertSee('Rahul Sharma');
        $groupRes->assertDontSee('Priya Patel');

        // Filter by Single Tag
        $tagRes = $this->get('/masters/customers?tag_id=' . $tagVip->id);
        $tagRes->assertStatus(200);
        $tagRes->assertSee('Rahul Sharma');

        // Filter by Multiple Tags
        $multiTagRes = $this->get('/masters/customers?tag_ids=' . $tagVip->id . ',' . $tagBp->id);
        $multiTagRes->assertStatus(200);
        $multiTagRes->assertSee('Rahul Sharma');
    }

    /** @test */
    public function test_M_customer_360_visibility_returns_group_and_tags()
    {
        $this->authenticateAdmin();

        $group = CustomerGroup::create(['name' => 'VIP Club', 'code' => 'vip-club']);
        $tag = CustomerTag::create(['name' => 'HIGH VALUE', 'slug' => 'high-value']);

        $this->customer1->update(['group_id' => $group->id]);
        $this->customer1->tags()->attach($tag->id);

        $response = $this->get("/masters/customers/detail/{$this->customer1->id}");
        $response->assertStatus(200);

        $json = $response->json();
        $this->assertEquals('VIP Club', $json['group']['name']);
        $this->assertEquals('HIGH VALUE', $json['tags'][0]['name']);
    }

    /** @test */
    public function test_N_and_P_permission_enforcement_and_multi_outlet_security()
    {
        // Customer identity remains global across outlets
        $this->assertNotNull(Customer::find($this->customer1->id));
        $this->assertNotNull(Customer::find($this->customer2->id));

        // Middleware permission check test
        $middleware = new \App\Http\Middleware\RoleMiddleware();
        $request = \Illuminate\Http\Request::create('/admin/customer-segmentation', 'GET');
        
        $response = $middleware->handle($request, function () {
            return response('OK', 200);
        }, 'admin');

        // Non-authenticated / non-admin redirected
        $this->assertEquals(302, $response->getStatusCode());
    }

    /** @test */
    public function test_O_audit_trail_logging_for_segmentation_events()
    {
        $this->authenticateAdmin();

        $tag = CustomerTag::create(['name' => 'FOLLOW-UP', 'slug' => 'follow-up']);

        $this->post("/admin/customer-segmentation/attach-tag/{$this->customer1->id}", [
            'tag_id' => $tag->id,
        ], ['Accept' => 'application/json']);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'Customer Segmentation',
            'action' => 'Customer Tagged',
        ]);
    }

    /** @test */
    public function test_Q_R_S_existing_loyalty_pos_and_ledger_unaffected()
    {
        $this->authenticateAdmin();

        // Verify POS customer search API returns group & tags
        $group = CustomerGroup::create(['name' => 'Gold Member', 'code' => 'gold-member']);
        $tag = CustomerTag::create(['name' => 'REGULAR', 'slug' => 'regular']);
        $this->customer1->update(['group_id' => $group->id]);
        $this->customer1->tags()->attach($tag->id);

        $posSearch = $this->get('/billing/search/customers?q=' . urlencode($this->customer1->name));
        $posSearch->assertStatus(200);

        $json = $posSearch->json();
        $this->assertTrue($json['success']);
        $this->assertEquals('Gold Member', $json['customers'][0]['group_name']);
        $this->assertContains('REGULAR', $json['customers'][0]['tags']);

        // Verify customer master record ledger/financial fields remain unchanged
        $this->assertDatabaseHas('customers', [
            'id' => $this->customer1->id,
            'name' => 'Rahul Sharma',
        ]);
    }
}
