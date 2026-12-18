<?php

namespace Database\Seeders;

use App\Models\Allergen;
use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\ModifierGroup;
use App\Models\ModifierIngredientUsage;
use App\Models\ModifierOption;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\ProductVariant;
use App\Models\ShopSetting;
use App\Services\SampleProductImageGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CoffeeShopSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSettings();
        $this->seedTables();

        $allergens = $this->seedAllergens();
        $ingredients = $this->seedIngredients($allergens);
        $groups = $this->seedModifierGroups($ingredients);
        $this->seedCatalog($allergens, $ingredients, $groups);
    }

    private function seedSettings(): void
    {
        $defaults = [
            'shop_name' => 'Roast & Bean Coffee Co.',
            'shop_tagline' => 'Small-batch espresso, artisan pastries, and slow mornings.',
            'shop_address' => '128 Mabini Street, Manila, Philippines',
            'shop_phone' => '+63 917 555 0148',
            'currency_symbol' => '₱',
            'service_charge_percent' => '0',
            'receipt_footer' => 'Thank you for visiting Roast & Bean! Please settle payment at the counter.',
        ];

        foreach ($defaults as $key => $value) {
            ShopSetting::setValue($key, $value, 'general');
        }
    }

    private function seedTables(): void
    {
        CafeTable::firstOrCreate(
            ['table_number' => 'SHOP'],
            [
                'name' => 'General Counter / Takeout',
                'qr_token' => 'shop-general-' . Str::random(16),
                'is_general_shop' => true,
                'is_active' => true,
            ]
        );

        for ($i = 1; $i <= 6; $i++) {
            CafeTable::firstOrCreate(
                ['table_number' => 'T' . $i],
                [
                    'name' => 'Table ' . $i,
                    'qr_token' => 'table-' . $i . '-' . Str::random(16),
                    'is_general_shop' => false,
                    'is_active' => true,
                ]
            );
        }
    }

    private function seedAllergens(): array
    {
        $list = [
            'milk' => 'Milk',
            'soy' => 'Soy',
            'peanuts' => 'Peanuts',
            'tree-nuts' => 'Tree Nuts',
            'gluten' => 'Gluten',
        ];

        $map = [];
        foreach ($list as $slug => $name) {
            $map[$slug] = Allergen::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        return $map;
    }

    private function seedIngredients(array $allergens): array
    {
        $items = [
            ['slug' => 'espresso-beans', 'name' => 'Espresso Beans', 'unit' => 'g', 'stock' => 5000, 'min' => 500, 'cost' => 1.80, 'allergens' => []],
            ['slug' => 'regular-milk', 'name' => 'Regular Milk', 'unit' => 'ml', 'stock' => 12000, 'min' => 1500, 'cost' => 0.11, 'allergens' => ['milk']],
            ['slug' => 'fresh-milk', 'name' => 'Fresh Milk', 'unit' => 'ml', 'stock' => 10000, 'min' => 1500, 'cost' => 0.14, 'allergens' => ['milk']],
            ['slug' => 'oat-milk', 'name' => 'Oat Milk', 'unit' => 'ml', 'stock' => 6000, 'min' => 1000, 'cost' => 0.22, 'allergens' => ['gluten']],
            ['slug' => 'soy-milk', 'name' => 'Soy Milk', 'unit' => 'ml', 'stock' => 6000, 'min' => 1000, 'cost' => 0.19, 'allergens' => ['soy']],
            ['slug' => 'condensed-milk', 'name' => 'Condensed Milk', 'unit' => 'ml', 'stock' => 3000, 'min' => 400, 'cost' => 0.16, 'allergens' => ['milk']],
            ['slug' => 'chocolate-sauce', 'name' => 'Chocolate Sauce', 'unit' => 'ml', 'stock' => 4000, 'min' => 500, 'cost' => 0.25, 'allergens' => ['milk', 'soy']],
            ['slug' => 'matcha-powder', 'name' => 'Ceremonial Matcha Powder', 'unit' => 'g', 'stock' => 1200, 'min' => 150, 'cost' => 3.50, 'allergens' => []],
            ['slug' => 'strawberry-puree', 'name' => 'Strawberry Puree', 'unit' => 'ml', 'stock' => 3000, 'min' => 400, 'cost' => 0.28, 'allergens' => []],
            ['slug' => 'black-tea', 'name' => 'Brewed Black Tea', 'unit' => 'ml', 'stock' => 8000, 'min' => 1000, 'cost' => 0.05, 'allergens' => []],
            ['slug' => 'vanilla-syrup', 'name' => 'Vanilla Syrup', 'unit' => 'ml', 'stock' => 2500, 'min' => 300, 'cost' => 0.30, 'allergens' => []],
            ['slug' => 'caramel-syrup', 'name' => 'Caramel Syrup', 'unit' => 'ml', 'stock' => 2500, 'min' => 300, 'cost' => 0.30, 'allergens' => []],
            ['slug' => 'hazelnut-syrup', 'name' => 'Hazelnut Syrup', 'unit' => 'ml', 'stock' => 2000, 'min' => 300, 'cost' => 0.32, 'allergens' => ['tree-nuts']],
            ['slug' => 'whipped-cream', 'name' => 'Whipped Cream', 'unit' => 'g', 'stock' => 2000, 'min' => 250, 'cost' => 0.35, 'allergens' => ['milk']],
            ['slug' => 'cup-12oz', 'name' => 'Coffee Cup (12oz/16oz)', 'unit' => 'pcs', 'stock' => 400, 'min' => 50, 'cost' => 4.50, 'allergens' => []],
            ['slug' => 'pastry-sleeve', 'name' => 'Pastry Sleeve / Box', 'unit' => 'pcs', 'stock' => 300, 'min' => 40, 'cost' => 3.00, 'allergens' => []],
            ['slug' => 'butter-croissant-unit', 'name' => 'Butter Croissant (Baked)', 'unit' => 'pcs', 'stock' => 35, 'min' => 6, 'cost' => 42.00, 'allergens' => ['gluten', 'milk']],
            ['slug' => 'choco-croissant-unit', 'name' => 'Chocolate Croissant (Baked)', 'unit' => 'pcs', 'stock' => 30, 'min' => 6, 'cost' => 48.00, 'allergens' => ['gluten', 'milk', 'soy']],
            ['slug' => 'choco-muffin-unit', 'name' => 'Chocolate Muffin', 'unit' => 'pcs', 'stock' => 25, 'min' => 5, 'cost' => 38.00, 'allergens' => ['gluten', 'milk', 'soy']],
            ['slug' => 'blueberry-muffin-unit', 'name' => 'Blueberry Muffin', 'unit' => 'pcs', 'stock' => 25, 'min' => 5, 'cost' => 38.00, 'allergens' => ['gluten', 'milk']],
            ['slug' => 'brownie-unit', 'name' => 'Fudge Brownie', 'unit' => 'pcs', 'stock' => 28, 'min' => 5, 'cost' => 35.00, 'allergens' => ['gluten', 'milk', 'tree-nuts']],
            ['slug' => 'cookie-unit', 'name' => 'Chocolate Chip Cookie', 'unit' => 'pcs', 'stock' => 40, 'min' => 8, 'cost' => 28.00, 'allergens' => ['gluten', 'milk', 'soy']],
            ['slug' => 'banana-bread-unit', 'name' => 'Banana Bread Slice', 'unit' => 'pcs', 'stock' => 24, 'min' => 5, 'cost' => 32.00, 'allergens' => ['gluten', 'tree-nuts']],
        ];

        $map = [];
        foreach ($items as $item) {
            $ing = Ingredient::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'unit' => $item['unit'],
                    'current_stock' => $item['stock'],
                    'reserved_stock' => 0,
                    'minimum_stock' => $item['min'],
                    'cost_per_unit' => $item['cost'],
                    'supplier_name' => 'Manila Roasters & Bakery Supply',
                    'is_available' => true,
                ]
            );
            $allergenIds = collect($item['allergens'])->map(fn ($a) => $allergens[$a]->id)->all();
            $ing->allergens()->sync($allergenIds);
            $map[$item['slug']] = $ing;
        }

        return $map;
    }

    private function seedModifierGroups(array $ingredients): array
    {
        $temp = ModifierGroup::firstOrCreate(['slug' => 'temperature'], [
            'name' => 'Temperature', 'selection_type' => 'single', 'is_required' => true, 'min_select' => 1, 'max_select' => 1, 'sort_order' => 1,
        ]);
        $this->seedOptions($temp, [
            ['name' => 'Hot', 'price' => 0, 'default' => true, 'sort' => 1],
            ['name' => 'Iced', 'price' => 10, 'default' => false, 'sort' => 2],
        ]);

        $sugar = ModifierGroup::firstOrCreate(['slug' => 'sugar-level'], [
            'name' => 'Sugar Level', 'selection_type' => 'single', 'is_required' => true, 'min_select' => 1, 'max_select' => 1, 'sort_order' => 2,
        ]);
        $this->seedOptions($sugar, [
            ['name' => '0%', 'price' => 0, 'default' => false, 'sort' => 1],
            ['name' => '25%', 'price' => 0, 'default' => false, 'sort' => 2],
            ['name' => '50%', 'price' => 0, 'default' => false, 'sort' => 3],
            ['name' => '75%', 'price' => 0, 'default' => false, 'sort' => 4],
            ['name' => '100%', 'price' => 0, 'default' => true, 'sort' => 5],
        ]);

        $milk = ModifierGroup::firstOrCreate(['slug' => 'milk-options'], [
            'name' => 'Milk Options', 'selection_type' => 'single', 'is_required' => true, 'min_select' => 1, 'max_select' => 1, 'sort_order' => 3,
        ]);
        $milkOpts = $this->seedOptions($milk, [
            ['name' => 'Regular Milk', 'price' => 0, 'default' => true, 'sort' => 1],
            ['name' => 'Fresh Milk', 'price' => 15, 'default' => false, 'sort' => 2],
            ['name' => 'Oat Milk', 'price' => 35, 'default' => false, 'sort' => 3],
            ['name' => 'Soy Milk', 'price' => 30, 'default' => false, 'sort' => 4],
        ]);

        ModifierIngredientUsage::firstOrCreate(
            ['modifier_option_id' => $milkOpts['Fresh Milk']->id, 'ingredient_id' => $ingredients['fresh-milk']->id],
            ['quantity' => 180, 'replaces_base_ingredient_id' => $ingredients['regular-milk']->id]
        );
        ModifierIngredientUsage::firstOrCreate(
            ['modifier_option_id' => $milkOpts['Oat Milk']->id, 'ingredient_id' => $ingredients['oat-milk']->id],
            ['quantity' => 180, 'replaces_base_ingredient_id' => $ingredients['regular-milk']->id]
        );
        ModifierIngredientUsage::firstOrCreate(
            ['modifier_option_id' => $milkOpts['Soy Milk']->id, 'ingredient_id' => $ingredients['soy-milk']->id],
            ['quantity' => 180, 'replaces_base_ingredient_id' => $ingredients['regular-milk']->id]
        );

        $addons = ModifierGroup::firstOrCreate(['slug' => 'additional-ingredients'], [
            'name' => 'Additional Ingredients', 'selection_type' => 'multiple', 'is_required' => false, 'min_select' => 0, 'max_select' => 5, 'sort_order' => 4,
        ]);
        $addonOpts = $this->seedOptions($addons, [
            ['name' => 'Espresso Shot', 'price' => 35, 'default' => false, 'sort' => 1],
            ['name' => 'Vanilla Syrup', 'price' => 20, 'default' => false, 'sort' => 2],
            ['name' => 'Caramel Syrup', 'price' => 20, 'default' => false, 'sort' => 3],
            ['name' => 'Hazelnut Syrup', 'price' => 20, 'default' => false, 'sort' => 4],
            ['name' => 'Whipped Cream', 'price' => 25, 'default' => false, 'sort' => 5],
        ]);

        $addonUsage = [
            'Espresso Shot' => [$ingredients['espresso-beans']->id, 18],
            'Vanilla Syrup' => [$ingredients['vanilla-syrup']->id, 20],
            'Caramel Syrup' => [$ingredients['caramel-syrup']->id, 20],
            'Hazelnut Syrup' => [$ingredients['hazelnut-syrup']->id, 20],
            'Whipped Cream' => [$ingredients['whipped-cream']->id, 25],
        ];
        foreach ($addonUsage as $optName => [$ingId, $qty]) {
            ModifierIngredientUsage::firstOrCreate(
                ['modifier_option_id' => $addonOpts[$optName]->id, 'ingredient_id' => $ingId],
                ['quantity' => $qty]
            );
        }

        return compact('temp', 'sugar', 'milk', 'addons');
    }

    private function seedOptions(ModifierGroup $group, array $options): array
    {
        $map = [];
        foreach ($options as $opt) {
            $map[$opt['name']] = ModifierOption::firstOrCreate(
                ['modifier_group_id' => $group->id, 'name' => $opt['name']],
                [
                    'price_adjustment' => $opt['price'],
                    'is_default' => $opt['default'],
                    'is_active' => true,
                    'sort_order' => $opt['sort'],
                ]
            );
        }

        return $map;
    }

    private function seedCatalog(array $allergens, array $ingredients, array $groups): void
    {
        $categories = [
            'coffee' => ['name' => 'Coffee', 'sort' => 1, 'desc' => 'Single-origin espresso and handcrafted signature coffees'],
            'non-coffee' => ['name' => 'Non-Coffee', 'sort' => 2, 'desc' => 'Ceremonial matcha, artisan chocolate, and refreshing teas'],
            'pastries' => ['name' => 'Pastries', 'sort' => 3, 'desc' => 'Freshly baked croissants, muffins, and brownies'],
            'add-ons' => ['name' => 'Add-ons', 'sort' => 4, 'desc' => 'Extra shots, syrups, plant-based milks, and toppings'],
        ];

        $catMap = [];
        foreach ($categories as $slug => $cat) {
            $catMap[$slug] = Category::firstOrCreate(
                ['slug' => $slug],
                ['name' => $cat['name'], 'description' => $cat['desc'], 'sort_order' => $cat['sort'], 'is_active' => true]
            );
        }

        $products = [
            // COFFEE
            ['cat' => 'coffee', 'name' => 'Espresso', 'price' => 95, 'featured' => false, 'milk' => false, 'beans' => 18, 'milk_ml' => 0, 'desc' => 'Rich double-pulled espresso with dense crema and cocoa notes.'],
            ['cat' => 'coffee', 'name' => 'Americano', 'price' => 110, 'featured' => false, 'milk' => false, 'beans' => 18, 'milk_ml' => 0, 'desc' => 'Double espresso lengthened with hot or chilled filtered water.'],
            ['cat' => 'coffee', 'name' => 'Cappuccino', 'price' => 135, 'featured' => false, 'milk' => true, 'beans' => 18, 'milk_ml' => 150, 'desc' => 'Velvety microfoam balanced over a bold double espresso shot.'],
            ['cat' => 'coffee', 'name' => 'Cafe Latte', 'price' => 140, 'featured' => true, 'milk' => true, 'beans' => 18, 'milk_ml' => 180, 'desc' => 'Silky steamed milk poured over house espresso.'],
            ['cat' => 'coffee', 'name' => 'Spanish Latte', 'price' => 155, 'featured' => true, 'milk' => true, 'beans' => 18, 'milk_ml' => 160, 'extra' => ['condensed-milk' => 30], 'desc' => 'Creamy espresso sweetened with condensed milk and textured milk.'],
            ['cat' => 'coffee', 'name' => 'Caramel Macchiato', 'price' => 160, 'featured' => true, 'milk' => true, 'beans' => 18, 'milk_ml' => 170, 'extra' => ['caramel-syrup' => 20, 'vanilla-syrup' => 10], 'removable' => ['caramel-syrup'], 'desc' => 'Layered milk, vanilla, espresso, and caramel drizzle.'],
            ['cat' => 'coffee', 'name' => 'Mocha', 'price' => 160, 'featured' => false, 'milk' => true, 'beans' => 18, 'milk_ml' => 160, 'extra' => ['chocolate-sauce' => 25, 'whipped-cream' => 20], 'removable' => ['whipped-cream'], 'desc' => 'Dark chocolate sauce folded into espresso, milk, and whipped cream.'],
            ['cat' => 'coffee', 'name' => 'Cold Brew', 'price' => 145, 'featured' => true, 'milk' => false, 'beans' => 24, 'milk_ml' => 0, 'desc' => '18-hour slow-steeped coarse-ground coffee, smooth and low-acid.'],

            // NON-COFFEE
            ['cat' => 'non-coffee', 'name' => 'Matcha Latte', 'price' => 155, 'featured' => true, 'milk' => true, 'beans' => 0, 'milk_ml' => 180, 'extra' => ['matcha-powder' => 5], 'desc' => 'Stone-ground ceremonial matcha whisked with creamy milk.'],
            ['cat' => 'non-coffee', 'name' => 'Classic Chocolate', 'price' => 140, 'featured' => false, 'milk' => true, 'beans' => 0, 'milk_ml' => 180, 'extra' => ['chocolate-sauce' => 30], 'desc' => 'Smooth dark cocoa blended with steamed or iced milk.'],
            ['cat' => 'non-coffee', 'name' => 'Iced Chocolate', 'price' => 145, 'featured' => false, 'milk' => true, 'beans' => 0, 'milk_ml' => 180, 'extra' => ['chocolate-sauce' => 30], 'desc' => 'Chilled rich chocolate over ice with silky milk.'],
            ['cat' => 'non-coffee', 'name' => 'Strawberry Milk', 'price' => 150, 'featured' => true, 'milk' => true, 'beans' => 0, 'milk_ml' => 180, 'extra' => ['strawberry-puree' => 35], 'desc' => 'House-made strawberry puree layered with cold fresh milk.'],
            ['cat' => 'non-coffee', 'name' => 'Classic Iced Tea', 'price' => 105, 'featured' => false, 'milk' => false, 'beans' => 0, 'milk_ml' => 0, 'extra' => ['black-tea' => 250], 'desc' => 'Crisp freshly brewed black tea served over ice.'],
            ['cat' => 'non-coffee', 'name' => 'Hot Chocolate', 'price' => 140, 'featured' => false, 'milk' => true, 'beans' => 0, 'milk_ml' => 180, 'extra' => ['chocolate-sauce' => 30, 'whipped-cream' => 20], 'removable' => ['whipped-cream'], 'desc' => 'Warm dark chocolate comfort topped with whipped cream.'],

            // PASTRIES
            ['cat' => 'pastries', 'name' => 'Butter Croissant', 'price' => 115, 'featured' => true, 'pastry' => 'butter-croissant-unit', 'desc' => 'Flaky, golden laminated French butter croissant.'],
            ['cat' => 'pastries', 'name' => 'Chocolate Croissant', 'price' => 130, 'featured' => false, 'pastry' => 'choco-croissant-unit', 'desc' => 'Crisp pastry filled with two batons of dark chocolate.'],
            ['cat' => 'pastries', 'name' => 'Chocolate Muffin', 'price' => 110, 'featured' => false, 'pastry' => 'choco-muffin-unit', 'desc' => 'Double-chocolate bakery muffin with molten cocoa chunks.'],
            ['cat' => 'pastries', 'name' => 'Blueberry Muffin', 'price' => 110, 'featured' => false, 'pastry' => 'blueberry-muffin-unit', 'desc' => 'Tender vanilla crumb bursting with wild blueberries.'],
            ['cat' => 'pastries', 'name' => 'Brownie', 'price' => 105, 'featured' => false, 'pastry' => 'brownie-unit', 'desc' => 'Dense, fudgy dark-chocolate brownie square.'],
            ['cat' => 'pastries', 'name' => 'Chocolate Chip Cookie', 'price' => 85, 'featured' => false, 'pastry' => 'cookie-unit', 'desc' => 'Brown-butter cookie with crisp edges and soft center.'],
            ['cat' => 'pastries', 'name' => 'Banana Bread', 'price' => 95, 'featured' => false, 'pastry' => 'banana-bread-unit', 'desc' => 'Moist roasted-banana loaf with toasted walnuts.'],

            // ADD-ONS (Standalone purchasable add-on items)
            ['cat' => 'add-ons', 'name' => 'Extra Espresso Shot', 'price' => 35, 'featured' => false, 'addon_ing' => ['espresso-beans' => 18], 'desc' => 'Additional single shot of house espresso.'],
            ['cat' => 'add-ons', 'name' => 'Vanilla Syrup', 'price' => 20, 'featured' => false, 'addon_ing' => ['vanilla-syrup' => 20], 'desc' => '20ml Madagascar vanilla syrup pump.'],
            ['cat' => 'add-ons', 'name' => 'Caramel Syrup', 'price' => 20, 'featured' => false, 'addon_ing' => ['caramel-syrup' => 20], 'desc' => '20ml salted caramel syrup pump.'],
            ['cat' => 'add-ons', 'name' => 'Hazelnut Syrup', 'price' => 20, 'featured' => false, 'addon_ing' => ['hazelnut-syrup' => 20], 'desc' => '20ml roasted hazelnut syrup pump.'],
            ['cat' => 'add-ons', 'name' => 'Oat Milk', 'price' => 35, 'featured' => false, 'addon_ing' => ['oat-milk' => 180], 'desc' => 'Barista-grade creamy oat milk upgrade.'],
            ['cat' => 'add-ons', 'name' => 'Soy Milk', 'price' => 30, 'featured' => false, 'addon_ing' => ['soy-milk' => 180], 'desc' => 'Smooth unsweetened soy milk upgrade.'],
            ['cat' => 'add-ons', 'name' => 'Whipped Cream', 'price' => 25, 'featured' => false, 'addon_ing' => ['whipped-cream' => 25], 'desc' => 'Freshly piped sweet whipped cream topping.'],
        ];

        $sort = 1;
        foreach ($products as $item) {
            $slug = Str::slug($item['name']);
            $isDrink = in_array($item['cat'], ['coffee', 'non-coffee'], true);

            $product = Product::firstOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $catMap[$item['cat']]->id,
                    'name' => $item['name'],
                    'description' => $item['desc'],
                    'base_price' => $item['price'],
                    'is_available' => true,
                    'is_sold_out' => false,
                    'is_featured' => $item['featured'],
                    'allow_customization' => $isDrink,
                    'sort_order' => $sort++,
                ]
            );

            if (! $product->image_path) {
                $product->loadMissing('category');
                $product->update([
                    'image_path' => SampleProductImageGenerator::generateForProduct($product),
                    'image_source' => 'local-curated-svg',
                ]);
            }

            if ($isDrink) {
                $this->seedDrinkVariantsAndGroups($product, $item, $groups, $ingredients);
            } elseif (isset($item['pastry'])) {
                $ing = $ingredients[$item['pastry']];
                ProductRecipe::firstOrCreate(
                    ['product_id' => $product->id, 'product_variant_id' => null, 'ingredient_id' => $ing->id],
                    ['quantity' => 1, 'is_removable' => false]
                );
                ProductRecipe::firstOrCreate(
                    ['product_id' => $product->id, 'product_variant_id' => null, 'ingredient_id' => $ingredients['pastry-sleeve']->id],
                    ['quantity' => 1, 'is_removable' => false]
                );
            } elseif (isset($item['addon_ing'])) {
                foreach ($item['addon_ing'] as $ingSlug => $qty) {
                    ProductRecipe::firstOrCreate(
                        ['product_id' => $product->id, 'product_variant_id' => null, 'ingredient_id' => $ingredients[$ingSlug]->id],
                        ['quantity' => $qty, 'is_removable' => false]
                    );
                }
            }
        }
    }

    private function seedDrinkVariantsAndGroups(Product $product, array $item, array $groups, array $ingredients): void
    {
        $variants = [
            ['name' => 'Small', 'code' => 'S', 'adj' => 0, 'default' => false, 'sort' => 1, 'mult' => 0.85],
            ['name' => 'Medium', 'code' => 'M', 'adj' => 20, 'default' => true, 'sort' => 2, 'mult' => 1.0],
            ['name' => 'Large', 'code' => 'L', 'adj' => 40, 'default' => false, 'sort' => 3, 'mult' => 1.25],
        ];

        $variantMap = [];
        foreach ($variants as $v) {
            $variantMap[$v['code']] = ProductVariant::firstOrCreate(
                ['product_id' => $product->id, 'name' => $v['name']],
                [
                    'size_code' => $v['code'],
                    'price_adjustment' => $v['adj'],
                    'is_default' => $v['default'],
                    'is_active' => true,
                    'sort_order' => $v['sort'],
                ]
            );
        }

        $groupSync = [
            $groups['temp']->id => ['sort_order' => 1],
            $groups['sugar']->id => ['sort_order' => 2],
            $groups['addons']->id => ['sort_order' => 4],
        ];
        if (! empty($item['milk'])) {
            $groupSync[$groups['milk']->id] = ['sort_order' => 3];
        }
        $product->modifierGroups()->syncWithoutDetaching($groupSync);

        $removableSlugs = $item['removable'] ?? [];

        foreach ($variants as $v) {
            $variant = $variantMap[$v['code']];
            $mult = $v['mult'];

            ProductRecipe::firstOrCreate(
                ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'ingredient_id' => $ingredients['cup-12oz']->id],
                ['quantity' => 1, 'is_removable' => false]
            );

            if (($item['beans'] ?? 0) > 0) {
                ProductRecipe::firstOrCreate(
                    ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'ingredient_id' => $ingredients['espresso-beans']->id],
                    ['quantity' => round($item['beans'] * $mult, 1), 'is_removable' => false]
                );
            }

            if (($item['milk_ml'] ?? 0) > 0) {
                ProductRecipe::firstOrCreate(
                    ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'ingredient_id' => $ingredients['regular-milk']->id],
                    ['quantity' => round($item['milk_ml'] * $mult, 1), 'is_removable' => true, 'replaces_group_slug' => 'milk-options']
                );
            }

            foreach (($item['extra'] ?? []) as $ingSlug => $qty) {
                ProductRecipe::firstOrCreate(
                    ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'ingredient_id' => $ingredients[$ingSlug]->id],
                    ['quantity' => round($qty * $mult, 1), 'is_removable' => in_array($ingSlug, $removableSlugs, true)]
                );
            }
        }
    }
}
