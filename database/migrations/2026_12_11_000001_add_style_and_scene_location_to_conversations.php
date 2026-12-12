<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('style', 20)->default('chat')->after('target_id');
        });

        Schema::table('conversation_messages', function (Blueprint $table) {
            $table->unsignedInteger('location_entity_id')->nullable()->after('in_game_date');
            $table->foreign('location_entity_id')->references('id')->on('entities')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('conversation_messages', function (Blueprint $table) {
            $table->dropForeign(['location_entity_id']);
            $table->dropColumn('location_entity_id');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn('style');
        });
    }
};
