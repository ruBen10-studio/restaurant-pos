<?php

namespace Tests\Feature;

use App\Models\Allergen;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\User;
use Database\Seeders\CoffeeShopSeeder;
use Database\Seeders\RolesAndUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminInventoryAndRecipesTest extends TestCase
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

    public function test_barista_cannot_access_ingredients_recipes_or_inventory(): void
    {
        $this->actingAs($this->barista)->get(route('admin.ingredients.index'))->assertForbidden();
        $this->actingAs($this->barista)->get(route('admin.recipes.index'))->assertForbidden();
        $this->actingAs($this->barista)->get(route('admin.inventory.index'))->assertForbidden();
    }

    public function test_admin_can_create_ingredient_and_manage_stock_movements(): void
    {
        $treeNuts = Allergen::where('slug', 'tree-nuts')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.ingredients.store'), [
                'name' => 'Almond Milk',
                'unit' => 'ml',
                'current_stock' => 1000,
                'minimum_stock' => 200,
                'cost_per_unit' => 0.25,
                'allergen_ids' => [$treeNuts->id],
                'is_available' => 1,
            ])
            ->assertRedirect();

        $ing = Ingredient::where('name', 'Almond Milk')->firstOrFail();
        $this->assertEquals(1000.0, (float) $ing->current_stock);
        $this->assertTrue($ing->allergens->contains($treeNuts));

        $this->actingAs($this->admin)
            ->post(route('admin.inventory.adjust'), [
                'ingredient_id' => $ing->id,
                'type' => 'received',
                'quantity' => 500,
                'notes' => 'Weekly delivery',
            ])
            ->assertRedirect();

        $this->assertEquals(1500.0, (float) $ing->fresh()->current_stock);

        $this->actingAs($this->admin)
            ->post(route('admin.inventory.adjust'), [
                'ingredient_id' => $ing->id,
                'type' => 'spoilage',
                'quantity' => 200,
                'notes' => 'Expired carton',
            ])
            ->assertRedirect();

        $this->assertEquals(1300.0, (float) $ing->fresh()->current_stock);
        $this->assertEquals(3, InventoryTransaction::where('ingredient_id', $ing->id)->count());

        // Cannot reduce below 0
        $this->actingAs($this->admin)
            ->post(route('admin.inventory.adjust'), [
                'ingredient_id' => $ing->id,
                'type' => 'wastage',
                'quantity' => 5000,
            ])
            ->assertSessionHasErrors('quantity');
    }

    public function test_admin_can_assign_and_remove_recipe_ingredient(): void
    {
        $latte = Product::where('slug', 'cafe-latte')->firstOrFail();
        $vanilla = Ingredient::where('slug', 'vanilla-syrup')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.recipes.store'), [
                'product_id' => $latte->id,
                'ingredient_id' => $vanilla->id,
                'quantity' => 15,
                'is_removable' => 1,
            ])
            ->assertRedirect();

        $recipe = ProductRecipe::where('product_id', $latte->id)
            ->where('ingredient_id', $vanilla->id)
            ->firstOrFail();
        $this->assertTrue($recipe->is_removable);

        $this->actingAs($this->admin)
            ->delete(route('admin.recipes.destroy', $recipe))
            ->assertRedirect();

        $this->assertDatabaseMissing('product_recipes', ['id' => $recipe->id]);
    }
}
