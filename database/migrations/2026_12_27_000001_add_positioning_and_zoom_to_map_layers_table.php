<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('map_layers', function (Blueprint $table) {
            $table->float('offset_x')->nullable()->after('height');
            $table->float('offset_y')->nullable()->after('offset_x');
            $table->float('min_zoom')->nullable()->after('type_id');
            $table->float('max_zoom')->nullable()->after('min_zoom');
        });
    }

    public function down(): void
    {
        Schema::table('map_layers', function (Blueprint $table) {
            $table->dropColumn(['offset_x', 'offset_y', 'min_zoom', 'max_zoom']);
        });
    }
};
