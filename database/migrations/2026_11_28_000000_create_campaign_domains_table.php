<?php

use App\Enums\CampaignDomainStatus;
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
        Schema::create('campaign_domains', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('campaign_id')->unique();
            $table->unsignedInteger('user_id')->unique();
            $table->string('domain', 191)->unique();
            $table->unsignedTinyInteger('status')->default(CampaignDomainStatus::Pending->value);
            $table->string('external_hostname_id', 191)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamps();

            $table->index('status');

            $table->foreign('campaign_id')->references('id')->on('campaigns')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_domains');
    }
};
