<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relations', function (Blueprint $table): void {
            $table->string('kinship', 32)->nullable()->after('relation');
            $table->string('kinship_subtype', 32)->nullable()->after('kinship');

            $table->index(['campaign_id', 'kinship'], 'relations_campaign_kinship_idx');
        });
    }

    public function down(): void
    {
        Schema::table('relations', function (Blueprint $table): void {
            $table->dropIndex('relations_campaign_kinship_idx');
            $table->dropColumn(['kinship', 'kinship_subtype']);
        });
    }
};
