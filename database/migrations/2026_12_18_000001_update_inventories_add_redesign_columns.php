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
        Schema::table('inventories', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('price', 45)->nullable();
            $table->string('weight', 45)->nullable();
            $table->string('charges', 45)->nullable();
            $table->index(['entity_id', 'position', 'sort_order'], 'inventories_entity_position_order_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropIndex('inventories_entity_position_order_idx');
            $table->dropColumn(['sort_order', 'price', 'weight', 'charges']);
        });
    }
};
