<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CoffeeShopSeeder;
use Database\Seeders\RolesAndUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCatalogAndTablesTest extends TestCase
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

    public function test_barista_cannot_manage_products_categories_or_tables(): void
    {
        $this->actingAs($this->barista)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($this->barista)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($this->barista)->get(route('admin.tables.index'))->assertForbidden();
    }

    public function test_admin_can_create_update_and_toggle_category(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Seasonal Drinks',
                'description' => 'Limited-time offerings',
                'sort_order' => 5,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $cat = Category::where('name', 'Seasonal Drinks')->firstOrFail();
        $this->assertTrue($cat->is_active);

        $this->actingAs($this->admin)
            ->patch(route('admin.categories.toggle', $cat))
            ->assertRedirect();

        $this->assertFalse($cat->fresh()->is_active);
    }

    public function test_admin_can_create_product_with_image_and_rejects_svg_upload(): void
    {
        Storage::fake('public');
        $cat = Category::where('slug', 'coffee')->firstOrFail();

        $fakeSvg = UploadedFile::fake()->create('xss.svg', 10, 'image/svg+xml');
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), [
                'category_id' => $cat->id,
                'name' => 'Bad Product',
                'base_price' => 120,
                'image' => $fakeSvg,
            ])
            ->assertSessionHasErrors('image');

        $minimalPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $png = UploadedFile::fake()->createWithContent('cortado.png', $minimalPng);
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), [
                'category_id' => $cat->id,
                'name' => 'Honey Cortado',
                'description' => 'Equal parts espresso and velvety honey milk.',
                'base_price' => 150,
                'is_available' => 1,
                'image' => $png,
                'variants' => [
                    ['name' => 'Regular', 'size_code' => 'R', 'price_adjustment' => 0, 'is_default' => 1, 'is_active' => 1],
                    ['name' => 'Double', 'size_code' => 'D', 'price_adjustment' => 35, 'is_default' => 0, 'is_active' => 1],
                ],
            ])
            ->assertRedirect();

        $product = Product::where('name', 'Honey Cortado')->firstOrFail();
        $this->assertEquals('admin-upload', $product->image_source);
        Storage::disk('public')->assertExists($product->image_path);
        $this->assertCount(2, $product->variants);

        $this->actingAs($this->admin)
            ->patch(route('admin.products.sold-out', $product))
            ->assertRedirect();
        $this->assertTrue($product->fresh()->is_sold_out);
    }

    public function test_admin_can_create_table_download_qr_and_regenerate_token(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.tables.store'), [
                'name' => 'Patio 1',
                'table_number' => 'P1',
            ])
            ->assertRedirect();

        $table = CafeTable::where('table_number', 'P1')->firstOrFail();
        $oldToken = $table->qr_token;

        $this->actingAs($this->admin)
            ->get(route('admin.tables.qr.download', $table))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');

        $this->actingAs($this->admin)
            ->get(route('admin.tables.qr.print', $table))
            ->assertOk()
            ->assertSee('Patio 1');

        $this->actingAs($this->admin)
            ->patch(route('admin.tables.qr.regenerate', $table))
            ->assertRedirect();

        $this->assertNotEquals($oldToken, $table->fresh()->qr_token);
        $this->get("/qr/{$oldToken}")->assertNotFound();
    }
}
