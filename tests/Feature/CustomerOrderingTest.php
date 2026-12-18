<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Ingredient;
use App\Models\ModifierOption;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockReservation;
use Database\Seeders\CoffeeShopSeeder;
use Database\Seeders\RolesAndUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerOrderingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndUsersSeeder::class, CoffeeShopSeeder::class]);
    }

    public function test_customer_can_browse_menu_and_filter_categories_without_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Cafe Latte')->assertSee('Butter Croissant');
        $this->get('/?category=pastries')->assertOk()->assertSee('Butter Croissant')->assertDontSee('Cold Brew');
    }

    public function test_qr_scan_associates_active_table_and_rejects_inactive_qr(): void
    {
        $table = CafeTable::where('table_number', 'T1')->firstOrFail();

        $this->get("/qr/{$table->qr_token}")
            ->assertRedirect(route('customer.menu'))
            ->assertSessionHas('active_table_id', $table->id);

        $table->update(['is_active' => false]);
        $this->get("/qr/{$table->qr_token}")->assertNotFound();
        $this->get('/qr/nonexistent-token-xyz')->assertNotFound();
    }

    public function test_server_prices_order_reserves_ingredients_and_prevents_duplicate_submission(): void
    {
        $latte = Product::where('slug', 'cafe-latte')->firstOrFail();
        $large = $latte->variants()->where('name', 'Large')->firstOrFail();
        $oatMilk = ModifierOption::where('name', 'Oat Milk')->firstOrFail();
        $extraShot = ModifierOption::where('name', 'Espresso Shot')->firstOrFail();
        $table = CafeTable::where('table_number', 'T2')->firstOrFail();

        $espressoBeans = Ingredient::where('slug', 'espresso-beans')->firstOrFail();
        $oatMilkIng = Ingredient::where('slug', 'oat-milk')->firstOrFail();
        $regularMilkIng = Ingredient::where('slug', 'regular-milk')->firstOrFail();

        $this->get("/qr/{$table->qr_token}")->assertRedirect();

        $this->post(route('customer.cart.add'), [
            'product_id' => $latte->id,
            'variant_id' => $large->id,
            'modifier_option_ids' => [$oatMilk->id, $extraShot->id],
            'quantity' => 2,
        ])->assertRedirect(route('customer.menu'));

        // Base 140 + Large 40 + Oat Milk 35 + Extra Shot 35 = 250 * 2 = 500
        $idempotencyKey = (string) Str::uuid();
        $response = $this->post(route('customer.checkout.store'), [
            'customer_name' => 'Alex',
            'allergy_notes' => 'Dairy allergy',
            'idempotency_key' => $idempotencyKey,
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('customer.order.track', $order->tracking_token));

        $this->assertEquals('500.00', $order->total_amount);
        $this->assertEquals('T2', $order->table_number_snapshot);
        $this->assertEquals('unpaid', $order->payment->status);

        // Large Cafe Latte = 22.5g beans + 18g extra shot = 40.5g * 2 = 81g
        // Oat milk replaces Regular Milk (225ml * 2 = 450ml)
        $this->assertEquals(81.0, (float) $espressoBeans->fresh()->reserved_stock);
        $this->assertEquals(450.0, (float) $oatMilkIng->fresh()->reserved_stock);
        $this->assertEquals(0.0, (float) $regularMilkIng->fresh()->reserved_stock);
        $this->assertEquals(3, StockReservation::where('order_id', $order->id)->count());

        // Duplicate submission with same idempotency key does not create a second order
        $this->withSession(['cart.items' => [['product_id' => $latte->id, 'quantity' => 1]]])
            ->post(route('customer.checkout.store'), ['idempotency_key' => $idempotencyKey])
            ->assertRedirect(route('customer.order.track', $order->tracking_token));

        $this->assertEquals(1, Order::count());
        $this->get("/order/{$order->order_number}")->assertNotFound();
        $this->get("/order/{$order->tracking_token}")->assertOk()->assertSee($order->order_number);
    }
}
