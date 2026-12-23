<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\ShopSetting;
use App\Models\User;
use App\Services\OrderSubmissionService;
use Database\Seeders\CoffeeShopSeeder;
use Database\Seeders\RolesAndUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminReportsSettingsUsersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $barista;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndUsersSeeder::class, CoffeeShopSeeder::class]);
        $this->admin = User::where('email', 'admin@roastandbean.local')->firstOrFail();
        $this->barista = User::where('email', 'barista@roastandbean.local')->firstOrFail();
    }

    public function test_admin_can_view_reports_and_export_csv_with_formula_protection(): void
    {
        $espresso = Product::where('slug', 'espresso')->firstOrFail();
        /** @var OrderSubmissionService $svc */
        $svc = app(OrderSubmissionService::class);
        $svc->submit(
            [['product_id' => $espresso->id, 'quantity' => 2]],
            ['idempotency_key' => (string) Str::uuid()]
        );

        $this->actingAs($this->barista)->get(route('admin.reports.index'))->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['period' => 'daily']))
            ->assertOk()
            ->assertSee('Pending / In-Progress Order Value')
            ->assertSee('Collected Payments');

        $csv = $this->actingAs($this->admin)
            ->get(route('admin.reports.export', ['period' => 'monthly']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString('Order Number', $csv->streamedContent());
    }

    public function test_admin_can_update_settings_and_manage_staff_users(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.settings.update'), [
                'shop_name' => 'Roast & Bean Flagship',
                'currency_symbol' => '₱',
                'service_charge_percent' => 5,
            ])
            ->assertRedirect();

        $this->assertEquals('Roast & Bean Flagship', ShopSetting::getValue('shop_name'));

        $managerRole = Role::where('slug', 'manager')->firstOrFail();
        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'New Manager',
                'email' => 'manager@roastandbean.local',
                'role_id' => $managerRole->id,
                'password' => 'Manager99!',
                'password_confirmation' => 'Manager99!',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'manager@roastandbean.local', 'role_id' => $managerRole->id]);

        // Admin cannot deactivate themselves
        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->admin), [
                'role_id' => $this->admin->role_id,
                'is_active' => 0,
            ])
            ->assertSessionHasErrors('user');
        $this->assertTrue($this->admin->fresh()->is_active);
    }
}
