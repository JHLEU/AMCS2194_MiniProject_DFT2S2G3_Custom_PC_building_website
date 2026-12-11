<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndUserSeeder::class);
    }

    public function test_guest_receives_not_found_when_accessing_erp(): void
    {
        $response = $this->get(route('erp.dashboard'));
        $response->assertNotFound();
    }

    public function test_customer_cannot_access_erp_dashboard(): void
    {
        $customer = User::where('email', 'customer@custompc.local')->first();
        $this->actingAs($customer);

        $response = $this->get(route('erp.dashboard'));
        $response->assertStatus(403);
    }

    public function test_admin_can_access_erp_dashboard_and_users(): void
    {
        $admin = User::where('email', 'admin@custompc.local')->first();
        $this->actingAs($admin);

        $response = $this->get(route('erp.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Operations Dashboard');

        $usersResponse = $this->get(route('erp.users.index'));
        $usersResponse->assertStatus(200);
        $usersResponse->assertSee('Staff &amp; User Account Management', false);
    }

    public function test_admin_can_create_update_and_delete_staff_accounts_with_self_protection(): void
    {
        $admin = User::where('email', 'admin@custompc.local')->firstOrFail();
        $techRole = Role::where('name', Role::ROLE_TECH)->firstOrFail();
        $warehouseRole = Role::where('name', Role::ROLE_WAREHOUSE)->firstOrFail();

        $this->actingAs($admin);

        // Create new staff user
        $this->post(route('erp.users.store'), [
            'name'     => 'Bench Tech Two',
            'username' => 'tech_two',
            'email'    => 'tech2@custompc.local',
            'phone'    => '+60 12-111 2222',
            'role_id'  => $techRole->id,
            'password' => 'password123',
        ])->assertRedirect(route('erp.users.index'));

        $created = User::where('username', 'tech_two')->firstOrFail();
        $this->assertTrue($created->isTech());

        // Update role & name
        $this->put(route('erp.users.update', $created), [
            'name'     => 'Warehouse Two',
            'username' => 'tech_two',
            'email'    => 'tech2@custompc.local',
            'phone'    => '+60 12-111 3333',
            'role_id'  => $warehouseRole->id,
        ])->assertRedirect(route('erp.users.index'));

        $this->assertTrue($created->fresh()->isWarehouse());
        $this->assertSame('Warehouse Two', $created->fresh()->name);

        // Self-delete guard for active Admin
        $this->delete(route('erp.users.destroy', $admin))
            ->assertRedirect(route('erp.users.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Delete other account succeeds
        $this->delete(route('erp.users.destroy', $created))
            ->assertRedirect(route('erp.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }

    public function test_warehouse_staff_can_access_inventory_but_not_user_management_or_financials(): void
    {
        $warehouse = User::where('email', 'warehouse@custompc.local')->first();
        $this->actingAs($warehouse);

        $response = $this->get(route('erp.dashboard'));
        $response->assertStatus(200)
            ->assertSee('Pending assign shipment orders')
            ->assertSee('Active suppliers')
            ->assertDontSee('Gross revenue')
            ->assertDontSee('Open tech support tickets')
            ->assertDontSee('Costing &amp; valuation', false);

        $this->get(route('erp.inventory.index'))->assertStatus(200);
        $this->get(route('erp.inventory.costing'))->assertStatus(403);
        $this->get(route('erp.finance.index'))->assertStatus(403);
        $this->get(route('erp.users.index'))->assertStatus(403);
    }

    public function test_tech_staff_can_access_support_but_not_user_management(): void
    {
        $tech = User::where('email', 'tech@custompc.local')->first();
        $this->actingAs($tech);

        $response = $this->get(route('erp.dashboard'));
        $response->assertStatus(200)
            ->assertDontSee('Gross revenue');

        $supportResponse = $this->get(route('erp.support.index'));
        $supportResponse->assertStatus(200);

        $usersResponse = $this->get(route('erp.users.index'));
        $usersResponse->assertStatus(403);
    }

    public function test_finance_staff_has_isolated_access_to_finance_costing_and_restock_only(): void
    {
        $finance = User::where('email', 'finance@custompc.local')->firstOrFail();
        $this->actingAs($finance);

        $this->get(route('erp.dashboard'))
            ->assertOk()
            ->assertSee('Gross revenue')
            ->assertSee('Total inventory valuation')
            ->assertSee('Restock POs awaiting approval');

        $this->get(route('erp.finance.index'))->assertOk();
        $this->get(route('erp.inventory.costing'))->assertOk();
        $this->get(route('erp.restock.index'))->assertOk();

        foreach ([
            route('erp.orders.index'),
            route('erp.products.index'),
            route('erp.inventory.index'),
            route('erp.serials.index'),
            route('erp.suppliers.index'),
            route('erp.support.index'),
            route('erp.chat.index'),
            route('erp.users.index'),
        ] as $blockedUrl) {
            $this->get($blockedUrl)->assertStatus(403);
        }
    }
}
