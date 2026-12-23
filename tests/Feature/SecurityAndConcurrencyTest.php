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
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SecurityAndConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndUsersSeeder::class, CoffeeShopSeeder::class]);
    }

    public function test_security_headers_are_applied_to_responses(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_archived_or_sold_out_product_cannot_be_added_to_cart(): void
    {
        $espresso = Product::where('slug', 'espresso')->firstOrFail();
        $espresso->update(['is_sold_out' => true]);

        $this->post(route('customer.cart.add'), [
            'product_id' => $espresso->id,
            'quantity' => 1,
        ])->assertSessionHasErrors('cart');
    }

    public function test_insufficient_stock_prevents_overselling_and_rolls_back_transaction(): void
    {
        $espresso = Product::where('slug', 'espresso')->firstOrFail();
        $beans = Ingredient::where('slug', 'espresso-beans')->firstOrFail();
        $beans->update(['current_stock' => 20, 'reserved_stock' => 0]);

        /** @var OrderSubmissionService $svc */
        $svc = app(OrderSubmissionService::class);

        try {
            // Requires > 20g of beans for 3 espressos
            $svc->submit(
                [['product_id' => $espresso->id, 'quantity' => 3]],
                ['idempotency_key' => (string) Str::uuid()]
            );
            $this->fail('Expected ValidationException due to insufficient stock.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cart', $e->errors());
        }

        $this->assertEquals(0, Order::count());
        $this->assertEquals(0.0, (float) $beans->fresh()->reserved_stock);
    }

    public function test_deactivated_staff_user_is_logged_out_and_blocked(): void
    {
        $barista = User::where('email', 'barista@roastandbean.local')->firstOrFail();
        $barista->update(['is_active' => false]);

        $this->actingAs($barista)
            ->get(route('admin.kds.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_checkout_endpoint_is_rate_limited(): void
    {
        $espresso = Product::where('slug', 'espresso')->firstOrFail();

        for ($i = 0; $i < 10; $i++) {
            $this->withSession(['cart.items' => [['product_id' => $espresso->id, 'quantity' => 1]]])
                ->post(route('customer.checkout.store'), [
                    'idempotency_key' => (string) Str::uuid(),
                ])
                ->assertRedirect();
        }

        $this->withSession(['cart.items' => [['product_id' => $espresso->id, 'quantity' => 1]]])
            ->post(route('customer.checkout.store'), [
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertStatus(429);
    }
}
