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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('topdawg_order_id')->nullable()->index()->after('mp_order_id');
            $table->string('topdawg_status')->nullable()->after('status');
            $table->json('topdawg_fulfillment')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['topdawg_order_id', 'topdawg_status', 'topdawg_fulfillment']);
        });
    }
};
