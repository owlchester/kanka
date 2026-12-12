<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversation_messages', function (Blueprint $table) {
            $table->boolean('is_whisper')->default(false)->after('location_entity_id');
            $table->json('metadata')->nullable()->after('is_whisper');
            $table->index(['conversation_id', 'is_whisper']);
        });

        Schema::create('conversation_message_recipients', function (Blueprint $table) {
            $table->unsignedInteger('conversation_message_id');
            $table->unsignedInteger('user_id');

            $table->primary(['conversation_message_id', 'user_id']);
            $table->foreign('conversation_message_id')
                ->references('id')
                ->on('conversation_messages')
                ->cascadeOnDelete();
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_message_recipients');

        Schema::table('conversation_messages', function (Blueprint $table) {
            $table->dropIndex(['conversation_id', 'is_whisper']);
            $table->dropColumn(['is_whisper', 'metadata']);
        });
    }
};
