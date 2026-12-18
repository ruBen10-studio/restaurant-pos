<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_tables', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('table_number', 30)->unique();
            $table->string('qr_token', 64)->unique();
            $table->boolean('is_general_shop')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 32)->unique();
            $table->string('tracking_token', 64)->unique();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('cafe_table_id')->nullable()->constrained('cafe_tables')->nullOnDelete();
            $table->string('table_number_snapshot', 30)->nullable();
            $table->string('customer_name', 100)->nullable();
            $table->text('allergy_notes')->nullable();
            $table->text('special_instructions')->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('additional_charges', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('preparing_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name_snapshot', 140);
            $table->string('variant_name_snapshot', 80)->nullable();
            $table->decimal('unit_price_snapshot', 10, 2);
            $table->decimal('modifiers_total_snapshot', 10, 2)->default(0);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 10, 2);
            $table->json('removed_ingredients_snapshot')->nullable();
            $table->string('special_notes', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('order_item_modifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('modifier_option_id')->nullable()->constrained()->nullOnDelete();
            $table->string('group_name_snapshot', 100);
            $table->string('option_name_snapshot', 100);
            $table->decimal('price_snapshot', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->string('status', 20)->default('reserved')->index(); // reserved | consumed | released
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });

        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 24)->index(); // received | reserved | consumed | released | adjustment | spoilage | wastage
            $table->decimal('quantity_change', 12, 3);
            $table->decimal('balance_after', 12, 3);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['ingredient_id', 'created_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 24)->default('unpaid')->index();
            $table->string('method', 40)->nullable();
            $table->string('reference', 120)->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('inventory_transactions');
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('order_item_modifiers');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('cafe_tables');
    }
};
