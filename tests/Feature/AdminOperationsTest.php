<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderSubmissionService;
use Database\Seeders\CoffeeShopSeeder;
use Database\Seeders\RolesAndUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndUsersSeeder::class, CoffeeShopSeeder::class]);
    }

    public function test_unauthenticated_user_cannot_access_admin_and_barista_is_restricted(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $barista = User::where('email', 'barista@roastandbean.local')->firstOrFail();
        $this->actingAs($barista)->get('/admin/kds')->assertOk();
        $this->actingAs($barista)->get('/admin/users')->assertForbidden();
    }

    public function test_admin_can_update_order_status_consume_or_release_stock_and_print_unpaid_receipt(): void
    {
        $admin = User::where('email', 'admin@roastandbean.local')->firstOrFail();
        $espresso = Product::where('slug', 'espresso')->firstOrFail();
        $beans = Ingredient::where('slug', 'espresso-beans')->firstOrFail();
        $initialBeans = (float) $beans->current_stock;

        /** @var OrderSubmissionService $svc */
        $svc = app(OrderSubmissionService::class);
        $order = $svc->submit(
            [['product_id' => $espresso->id, 'quantity' => 1]],
            ['idempotency_key' => (string) Str::uuid(), 'allergy_notes' => 'No dairy']
        );

        $this->assertGreaterThan(0, (float) $beans->fresh()->reserved_stock);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_PREPARING])
            ->assertRedirect();

        $this->assertEquals(Order::STATUS_PREPARING, $order->fresh()->status);
        $this->assertEquals(0.0, (float) $beans->fresh()->reserved_stock);
        $this->assertLessThan($initialBeans, (float) $beans->fresh()->current_stock);

        $this->actingAs($admin)
            ->get(route('admin.orders.receipt', ['order' => $order->id, 'width' => '58']))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('PAYMENT STATUS: UNPAID');
    }
}
