<?php

use App\Enums\ConversationMessageKind;
use App\Models\Conversation;
use App\Models\ConversationMessage;

it('indexes visible scenes across the whole thread only on initial load', function () {
    $this->asUser()->withCampaign();
    $conversation = Conversation::factory()->create(['campaign_id' => 1]);
    $thread = route('conversations.conversation_messages.index', [1, $conversation]);
    $factory = ConversationMessage::factory()->for($conversation);
    $scene = $factory->state(['kind' => ConversationMessageKind::Scene]);
    $opening = $scene->create(['message' => 'The crossing']);
    $scene->create(['is_whisper' => true, 'message' => 'Unseen']);
    $factory->count(20)->create();
    $closing = $scene->create(['message' => 'Daybreak', 'in_game_date' => 'Winter 7']);
    $this->asPlayer();

    $this->getJson($thread)->assertOk()
        ->assertJsonCount(20, 'data.messages')
        ->assertJsonPath('data.scenes.*.id', [$opening->id, $closing->id])
        ->assertJsonPath('data.scenes.1.in_game_date', 'Winter 7')
        ->assertJsonPath('data.first_message_id', $opening->id);

    $this->getJson($thread . '?newest=' . ($opening->id - 1))->assertOk()
        ->assertJsonPath('data.messages.0.message', 'The crossing')
        ->assertJsonMissingPath('data.scenes')
        ->assertJsonMissingPath('data.first_message_id');
});
