<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allergens', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->string('unit', 16)->default('g'); // g | ml | pcs
            $table->decimal('current_stock', 12, 3)->default(0);
            $table->decimal('reserved_stock', 12, 3)->default(0);
            $table->decimal('minimum_stock', 12, 3)->default(0);
            $table->decimal('cost_per_unit', 10, 4)->default(0);
            $table->string('supplier_name', 140)->nullable();
            $table->string('supplier_contact', 140)->nullable();
            $table->boolean('is_available')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('ingredient_allergen', function (Blueprint $table) {
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('allergen_id')->constrained()->cascadeOnDelete();
            $table->primary(['ingredient_id', 'allergen_id']);
        });

        Schema::create('product_allergen', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('allergen_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'allergen_id']);
        });

        Schema::create('product_recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->boolean('is_removable')->default(false);
            $table->string('replaces_group_slug', 60)->nullable();
            $table->timestamps();

            $table->index(['product_id', 'product_variant_id']);
        });

        Schema::create('modifier_ingredient_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modifier_option_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->foreignId('replaces_base_ingredient_id')->nullable()->constrained('ingredients')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modifier_ingredient_usages');
        Schema::dropIfExists('product_recipes');
        Schema::dropIfExists('product_allergen');
        Schema::dropIfExists('ingredient_allergen');
        Schema::dropIfExists('ingredients');
        Schema::dropIfExists('allergens');
    }
};
