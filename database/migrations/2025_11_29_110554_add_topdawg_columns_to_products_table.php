<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('tdid')->nullable()->unique()->after('id');
            $table->string('upc')->nullable()->after('sku');
            $table->string('brand')->nullable()->after('name');
            $table->string('department')->nullable();
            $table->string('section')->nullable();
            $table->string('category')->nullable();
            $table->integer('pack_of')->default(1);
            $table->integer('quantity_initial')->default(0);
            $table->string('international_shipping')->default('no');
            $table->decimal('weight', 10, 2)->nullable();
            $table->json('dimensions')->nullable();
            $table->json('product_images')->nullable();
            $table->json('channel_restrictions')->nullable();
            $table->decimal('msrp', 10, 2)->nullable();
            $table->timestamp('product_updated_at')->nullable();
            $table->timestamp('topdawg_synced_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'tdid', 'upc', 'brand', 'department', 'section', 'category',
                'pack_of', 'quantity_initial', 'international_shipping',
                'weight', 'dimensions', 'product_images', 'channel_restrictions',
                'msrp', 'product_updated_at', 'topdawg_synced_at'
            ]);
        });
    }
};
