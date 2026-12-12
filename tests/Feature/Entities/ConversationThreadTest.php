<?php

use App\Enums\CampaignVisibility;
use App\Enums\ConversationStyle;
use App\Enums\ConversationTarget;
use App\Enums\EntityTypeCode;
use App\Enums\Permission;
use App\Events\Conversations\MessageChanged;
use App\Http\Middleware\ReplicationSwitcher;
use App\Models\Attribute;
use App\Models\Campaign;
use App\Models\CampaignPermission;
use App\Models\CampaignUser;
use App\Models\Character;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\EntityType;
use App\Models\Location;
use App\Models\User;
use App\Notifications\Header;
use App\Services\Campaign\CreateService;
use App\Services\Images\Avatar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->asUser()->withCampaign(['visibility_id' => CampaignVisibility::public]);
    $this->conversation = Conversation::factory()->create([
        'campaign_id' => 1,
        'target_id' => ConversationTarget::users,
    ]);
    $this->page = route('entities.show', [1, $this->conversation->entity]);
    $this->thread = route('conversations.conversation_messages.index', [1, $this->conversation]);
});

it('lets guests and read-only members read but not post', function (bool $guest) {
    ConversationMessage::factory()->for($this->conversation)->for(User::firstOrFail(), 'participant')
        ->create(['message' => 'We meet at dawn.']);

    if ($guest) {
        auth()->forgetGuards();
        auth()->shouldUse('web');
        $this->withoutMiddleware(ReplicationSwitcher::class);
    } else {
        $this->asPlayer();
    }

    $this->get($this->page)->assertOk()
        ->assertSee('data-can-manage="0"', false)
        ->assertSee('data-send=""', false);
    $this->getJson($this->thread)->assertOk()
        ->assertJsonPath('data.messages.0.message', 'We meet at dawn.')
        ->assertJsonPath('data.messages.0.can_edit', false)
        ->assertJsonPath('data.messages.0.can_delete', false)
        ->assertJsonStructure(['data' => ['messages' => [['avatar']]]]);
    $this->postJson($this->thread, ['message' => 'Hello'])->assertForbidden();
})->with([true, false]);

it('never publishes a private command without another recipient', function (string $command, bool $selfOnly) {
    $this->postJson($this->thread, [
        'message' => $command,
        'whisper_user_ids' => $selfOnly ? [auth()->id()] : [],
    ])->assertUnprocessable()->assertJsonValidationErrors('whisper_user_ids');

    expect($this->conversation->messages()->exists())->toBeFalse();
})->with([
    ['/wroll 1d20', false],
    ['/whisper Secret note', false],
    ['/w Secret note', false],
    ['A private note', true],
]);

it('allows scene titles starting with a whisper prefix while still rejecting whisper recipients on scenes', function () {
    $recipient = User::factory()->create();
    $this->postJson($this->thread, [
        'kind' => 'scene',
        'message' => '/w is for whisper',
        'whisper_user_ids' => [$recipient->id],
    ])->assertUnprocessable()->assertJsonValidationErrors('whisper_user_ids');

    $this->postJson($this->thread, [
        'kind' => 'scene',
        'message' => '/w is for whisper',
    ])->assertCreated()
        ->assertJsonPath('data.kind', 'scene')
        ->assertJsonPath('data.is_whisper', false)
        ->assertJsonPath('data.message', '/w is for whisper');
});

it('marks the conversation closed and rejects new messages', function () {
    $message = ConversationMessage::factory()->for($this->conversation)->for(User::firstOrFail(), 'participant')->create();
    $this->conversation->update(['is_closed' => true]);

    $this->get($this->page)->assertOk()
        ->assertSee('data-closed="1"', false)
        ->assertSee('data-send=""', false);
    $this->postJson($this->thread, ['message' => 'Hello'])->assertForbidden();
    $this->putJson($this->thread . '/' . $message->id, ['message' => 'Hello'])->assertForbidden();
});

it('offers registered entity speakers in participant order and only accepts those speakers', function () {
    $this->conversation->update(['target_id' => ConversationTarget::entities]);
    [$unlisted, $second, $first] = Character::factory()->count(3)->create(['campaign_id' => 1])->map->entity;

    $this->get($this->page)->assertOk()
        ->assertSee('data-can-manage="1"', false)
        ->assertSee('data-speakers="[]"', false)
        ->assertDontSee('row-add-note-button', false);

    foreach ([$first, $second] as $speaker) {
        $this->conversation->participants()->create(['participant_id' => $speaker->id, 'participant_type' => $speaker->getMorphClass()]);
    }
    $this->get($this->page)->assertOk()
        ->assertSee('data-speakers="' . e(json_encode([
            [
                'id' => $first->id,
                'name' => $first->name,
                'avatar' => Avatar::for($first)->fallback()->size(40)->thumbnail(),
            ],
            [
                'id' => $second->id,
                'name' => $second->name,
                'avatar' => Avatar::for($second)->fallback()->size(40)->thumbnail(),
            ],
        ])) . '"', false);

    $this->postJson($this->thread, ['entity_id' => $unlisted->id, 'message' => 'Not a participant'])
        ->assertUnprocessable()->assertJsonValidationErrors('entity_id');
    $this->postJson($this->thread, ['entity_id' => $first->id, 'message' => "First line\nSecond line"])
        ->assertCreated()
        ->assertJsonPath('data.entity_id', $first->id)
        ->assertJsonPath('data.message', "First line\nSecond line");
});

it('does not let members speak as a listed entity they cannot edit', function () {
    $this->conversation->update(['target_id' => ConversationTarget::entities]);
    $speaker = Character::factory()->create(['campaign_id' => 1])->entity;
    $this->conversation->participants()->create(['participant_id' => $speaker->id, 'participant_type' => $speaker->getMorphClass()]);
    $player = $this->conversation->campaign->roles()->where('is_public', false)->where('is_admin', false)->firstOrFail();
    CampaignPermission::create([
        'campaign_role_id' => $player->id,
        'action' => Permission::Update->value,
        'entity_type_id' => $this->conversation->entity->type_id,
        'access' => true,
    ]);
    $this->asPlayer();

    $this->get($this->page)->assertOk()
        ->assertSee('data-can-manage="1"', false)
        ->assertSee('data-speakers="[]"', false)
        ->assertDontSee('row-add-note-button', false);
    $this->postJson($this->thread, ['entity_id' => $speaker->id, 'message' => 'Not my character'])
        ->assertUnprocessable()->assertJsonValidationErrors('entity_id');
});

it('validates the composer message length for standard (4000) and premium (10000) campaigns', function () {
    $this->get($this->page)->assertOk()
        ->assertSee('data-max-length="4000"', false);

    $this->postJson($this->thread, ['message' => str_repeat('a', 4000)])
        ->assertCreated();

    $this->postJson($this->thread, ['message' => str_repeat('a', 4001)])
        ->assertUnprocessable()->assertJsonValidationErrors('message');

    DB::table('campaigns')->where('id', $this->conversation->campaign_id)->update(['boost_count' => 4]);

    $this->get($this->page)->assertOk()
        ->assertSee('data-max-length="10000"', false);

    $this->postJson($this->thread, ['message' => str_repeat('a', 10000)])
        ->assertCreated();

    $this->postJson($this->thread, ['message' => str_repeat('a', 10001)])
        ->assertUnprocessable()->assertJsonValidationErrors('message');
});

it('does not modify messages from another conversation', function () {
    $other = Conversation::factory()->create(['campaign_id' => 1, 'target_id' => ConversationTarget::users]);
    $message = ConversationMessage::factory()->for($other)->for(User::firstOrFail(), 'participant')->create();

    $this->putJson($this->thread . '/' . $message->id, ['message' => 'Changed'])->assertNotFound();
    $this->deleteJson($this->thread . '/' . $message->id)->assertNotFound();
});

it('reports earlier history only when another page exists', function (int $count) {
    $messages = ConversationMessage::factory()->count($count)->for($this->conversation)
        ->for(User::firstOrFail(), 'participant')->create();

    $this->getJson($this->thread)->assertOk()
        ->assertJsonCount(min($count, 20), 'data.messages')
        ->assertJsonPath('data.messages.*.id', $messages->pluck('id')->slice(-20)->values()->all())
        ->assertJsonPath('data.previous', $count > 20);

    if ($count > 20) {
        $this->getJson($this->thread . '?oldest=' . $messages[1]->id)->assertOk()
            ->assertJsonPath('data.messages.*.id', [$messages[0]->id])
            ->assertJsonPath('data.previous', false);
    }
})->with([0, 1, 20, 21]);

it('pages forward without skipping intervening replies or changing the history flag', function () {
    $messages = ConversationMessage::factory()->count(21)->for($this->conversation)
        ->for(User::firstOrFail(), 'participant')->create();
    $sent = $this->postJson($this->thread, ['message' => 'Just sent'])->assertCreated()
        ->assertJsonPath('data.message', 'Just sent')->json('data.id');

    $this->getJson($this->thread . '?newest=0')->assertOk()
        ->assertJsonPath('data.messages.*.id', $messages->pluck('id')->take(20)->all())
        ->assertJsonPath('data.more_newer', true)
        ->assertJsonMissingPath('data.previous');

    $this->getJson($this->thread . '?newest=' . $messages[19]->id)->assertOk()
        ->assertJsonPath('data.messages.*.id', [$messages[20]->id, $sent])
        ->assertJsonPath('data.more_newer', false)
        ->assertJsonMissingPath('data.previous');
});

it('edits only the text and returns the edited message', function () {
    $author = User::firstOrFail();
    $message = ConversationMessage::factory()->for($this->conversation)->for($author, 'participant')->create();
    $other = User::factory()->create();
    $this->travel(1)->minutes();

    $this->putJson($this->thread . '/' . $message->id, ['user_id' => $other->id, 'message' => 'Revised'])
        ->assertOk()
        ->assertJsonPath('data.id', $message->id)
        ->assertJsonPath('data.from_id', $author->id)
        ->assertJsonPath('data.message', 'Revised')
        ->assertJsonPath('data.is_updated', true);
});

it('is no longer marked deprecated', function () {
    expect(EntityType::where('code', 'conversation')->firstOrFail()->isDeprecated())->toBeFalse();
});

it('enables conversations by default on newly created campaigns', function () {
    $campaign = app(CreateService::class)
        ->user(User::firstOrFail())
        ->data(['name' => 'Conversations Enabled', 'locale' => 'en'])
        ->create();

    expect((bool) $campaign->setting->conversations)->toBeTrue();
});

it('lists, adds, and removes participants via JSON', function () {
    $this->conversation->update(['target_id' => ConversationTarget::entities]);
    $speaker = Character::factory()->create(['campaign_id' => 1])->entity;
    $participantsUrl = route('conversations.conversation_participants.index', [1, $this->conversation]);

    $this->getJson($participantsUrl)->assertOk()
        ->assertJsonPath('participants', [])
        ->assertJsonPath('speakers', []);

    $response = $this->postJson($participantsUrl, [
        'entity_ids' => [$speaker->id],
    ])->assertCreated()
        ->assertJsonPath('participants.0.participant_id', $speaker->id)
        ->assertJsonPath('speakers.0.id', $speaker->id);

    $deleteUrl = $response->json('participants.0.delete_url');
    $this->deleteJson($deleteUrl)->assertOk()
        ->assertJsonPath('participants', [])
        ->assertJsonPath('speakers', []);
});

it('rejects participants from another campaign', function () {
    $this->conversation->update(['target_id' => ConversationTarget::entities]);
    $otherCampaign = Campaign::factory()->create();
    $foreignEntity = Character::factory()->create(['campaign_id' => $otherCampaign->id])->entity;
    $foreignUser = User::factory()->create();
    $participantsUrl = route('conversations.conversation_participants.store', [1, $this->conversation]);

    $this->postJson($participantsUrl, ['entity_ids' => [$foreignEntity->id]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('entity_ids');

    $this->conversation->update(['target_id' => ConversationTarget::users]);
    $this->postJson($participantsUrl, ['user_ids' => [$foreignUser->id]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('user_ids');
});

it('lets authors edit and delete messages older than one hour', function () {
    $author = User::firstOrFail();
    $message = ConversationMessage::factory()->for($this->conversation)->for($author, 'participant')->create();
    $this->travel(3)->hours();

    $this->putJson($this->thread . '/' . $message->id, ['message' => 'Edited much later'])
        ->assertOk()
        ->assertJsonPath('data.message', 'Edited much later');

    $this->deleteJson($this->thread . '/' . $message->id)
        ->assertOk()
        ->assertJsonPath('success', true);
});

it('lets campaign admins delete another member message but not non-admin players', function () {
    $admin = User::firstOrFail();
    $message = ConversationMessage::factory()->for($this->conversation)->for($admin, 'participant')->create();

    $playerRole = $this->conversation->campaign->roles()->where('is_public', false)->where('is_admin', false)->firstOrFail();
    CampaignPermission::create([
        'campaign_role_id' => $playerRole->id,
        'action' => Permission::Update->value,
        'entity_type_id' => $this->conversation->entity->type_id,
        'access' => true,
    ]);

    $this->asPlayer();
    $this->deleteJson($this->thread . '/' . $message->id)->assertForbidden();

    $playerMessage = ConversationMessage::factory()->for($this->conversation)->for(auth()->user(), 'participant')->create();
    $this->actingAs($admin);
    $this->deleteJson($this->thread . '/' . $playerMessage->id)->assertOk();
});

it('formats markdown, kanka mentions, and /me actions while escaping XSS', function () {
    $character = Character::factory()->create(['campaign_id' => 1, 'name' => 'Lyra']);
    $entityId = $character->entity->id;

    $response = $this->postJson($this->thread, [
        'message' => "**Hello** *world*\n> Quote\n[character:{$entityId}]",
    ])->assertCreated()
        ->assertJsonPath('data.is_action', false);

    $html = $response->json('data.message_html');
    expect($html)
        ->toContain('<strong>Hello</strong>')
        ->toContain('<em>world</em>')
        ->toContain('<blockquote>')
        ->toContain('entity-mention')
        ->toContain('text-link')
        ->toContain('Lyra');

    $actionResponse = $this->postJson($this->thread, [
        'message' => '/me draws a blade',
    ])->assertCreated()
        ->assertJsonPath('data.is_action', true);

    expect($actionResponse->json('data.message_html'))
        ->toContain('draws a blade')
        ->not->toContain('/me ');

    $xssResponse = $this->postJson($this->thread, [
        'message' => "<script>alert(1)</script> [character:{$entityId}|<script>alert(2)</script>] [click](javascript:alert(3))",
    ])->assertCreated();

    expect($xssResponse->json('data.message_html'))
        ->not->toContain('<script>')
        ->not->toContain('href="javascript:')
        ->toContain('&lt;script&gt;');
});

it('creates and edits scene dividers and narrator messages with optional in-game dates', function () {
    $this->conversation->update(['target_id' => ConversationTarget::entities]);

    $scene = $this->postJson($this->thread, [
        'kind' => 'scene',
        'message' => 'Arrival at Daggerford',
        'in_game_date' => '14 Mirtul, 1492 DR',
    ])->assertCreated()
        ->assertJsonPath('data.kind', 'scene')
        ->assertJsonPath('data.message', 'Arrival at Daggerford')
        ->assertJsonPath('data.in_game_date', '14 Mirtul, 1492 DR')
        ->assertJsonPath('data.entity_id', null);

    $this->putJson($this->thread . '/' . $scene->json('data.id'), [
        'message' => 'Midnight at Daggerford',
        'in_game_date' => '15 Mirtul, 1492 DR',
    ])->assertOk()
        ->assertJsonPath('data.message', 'Midnight at Daggerford')
        ->assertJsonPath('data.in_game_date', '15 Mirtul, 1492 DR');

    $this->postJson($this->thread, [
        'kind' => 'narrator',
        'message' => 'A cold mist rolls across the cobblestones.',
    ])->assertCreated()
        ->assertJsonPath('data.kind', 'narrator')
        ->assertJsonPath('data.entity_id', null);
});

it('notifies other participating users without notifying the sender or unauthorized users', function () {
    $sender = User::firstOrFail();
    $privateCampaign = app(CreateService::class)
        ->user($sender)
        ->data(['name' => 'Private Campaign', 'locale' => 'en'])
        ->create();
    $this->actingAs($sender->fresh());
    $conversation = Conversation::factory()->create([
        'campaign_id' => $privateCampaign->id,
        'target_id' => ConversationTarget::users,
    ]);

    $otherAdmin = User::factory()->create();
    $outsider = User::factory()->create();

    $adminRole = $privateCampaign->roles()->where('is_admin', true)->firstOrFail();
    CampaignUser::create(['campaign_id' => $privateCampaign->id, 'user_id' => $otherAdmin->id]);
    $adminRole->users()->create(['user_id' => $otherAdmin->id]);

    $conversation->participants()->create(['participant_id' => $sender->id, 'participant_type' => User::class]);
    $conversation->participants()->create(['participant_id' => $otherAdmin->id, 'participant_type' => User::class]);
    $conversation->participants()->create(['participant_id' => $outsider->id, 'participant_type' => User::class]);

    Notification::fake();

    $this->postJson(route('conversations.conversation_messages.store', [$privateCampaign, $conversation]), [
        'message' => 'Meet at the tavern',
    ])->assertCreated();

    Notification::assertSentTo($otherAdmin, Header::class, fn (Header $notification) => $notification->key === 'conversation.new_message');
    Notification::assertNotSentTo($sender, Header::class);
    Notification::assertNotSentTo($outsider, Header::class);
});

it('stores and exposes conversation style across web and API', function () {
    $this->conversation->update(['style' => ConversationStyle::Letter]);

    $this->get($this->page)->assertOk()
        ->assertSee('data-style="letter"', false);

    $this->getJson('/api/1.0/campaigns/1/conversations/' . $this->conversation->id)
        ->assertOk()
        ->assertJsonPath('data.style', 'letter');

    $this->postJson('/api/1.0/campaigns/1/conversations', [
        'name' => 'Royal Letters',
        'target_id' => ConversationTarget::entities->value,
        'style' => 'script',
    ])->assertCreated()
        ->assertJsonPath('data.style', 'script');

    $this->postJson('/api/1.0/campaigns/1/conversations', [
        'name' => 'Invalid Style',
        'target_id' => ConversationTarget::entities->value,
        'style' => 'novel',
    ])->assertUnprocessable();
});

it('links visible campaign locations on scene dividers and hides private locations from unauthorized viewers', function () {
    $location = Location::factory()->create(['campaign_id' => 1, 'name' => 'Rusty Anchor']);
    $privateLocation = Location::factory()->create(['campaign_id' => 1, 'name' => 'Secret Vault', 'is_private' => true]);
    $otherCampaign = Campaign::factory()->create();
    $foreignLocation = Location::factory()->create(['campaign_id' => $otherCampaign->id]);

    $locationSearchUrl = route('search-list', [$this->conversation->campaign, EntityTypeCode::Location->id()]);
    $this->get($this->page)->assertOk()
        ->assertSee('data-location-search-url="' . $locationSearchUrl . '"', false);

    $this->getJson($locationSearchUrl . '?q=Rusty&entity=1')
        ->assertOk()
        ->assertJsonFragment(['entity_id' => $location->entity->id, 'name' => 'Rusty Anchor']);

    $this->postJson($this->thread, [
        'kind' => 'scene',
        'message' => 'Foreign Scene',
        'location_entity_id' => $foreignLocation->entity->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('location_entity_id');

    $scene = $this->postJson($this->thread, [
        'kind' => 'scene',
        'message' => 'Arrival',
        'location_entity_id' => $location->entity->id,
    ])->assertCreated()
        ->assertJsonPath('data.location.id', $location->entity->id)
        ->assertJsonPath('data.location.name', 'Rusty Anchor');

    $this->putJson($this->thread . '/' . $scene->json('data.id'), [
        'message' => 'Secret Meeting',
        'location_entity_id' => $privateLocation->entity->id,
    ])->assertOk()
        ->assertJsonPath('data.location.id', $privateLocation->entity->id)
        ->assertJsonPath('data.location.name', 'Secret Vault');

    $this->asPlayer();
    $this->getJson($this->thread . '?id=' . $scene->json('data.id'))
        ->assertOk()
        ->assertJsonCount(1, 'data.messages')
        ->assertJsonPath('data.messages.0.id', $scene->json('data.id'))
        ->assertJsonPath('data.messages.0.location', null);
});

it('broadcasts MessageChanged with only action and id on create, update, and delete', function () {
    Event::fake([MessageChanged::class]);

    $created = $this->postJson($this->thread, ['message' => 'Hello Reverb'])->assertCreated();
    $messageId = $created->json('data.id');

    Event::assertDispatched(MessageChanged::class, function (MessageChanged $event) use ($messageId): bool {
        return $event->conversationId === $this->conversation->id
            && $event->messageId === $messageId
            && $event->action === 'created'
            && $event->broadcastWith() === ['action' => 'created', 'id' => $messageId];
    });

    $this->putJson($this->thread . '/' . $messageId, ['message' => 'Updated Reverb'])->assertOk();
    Event::assertDispatched(MessageChanged::class, fn (MessageChanged $event): bool => $event->action === 'updated' && $event->messageId === $messageId);

    $this->deleteJson($this->thread . '/' . $messageId)->assertOk();
    Event::assertDispatched(MessageChanged::class, fn (MessageChanged $event): bool => $event->action === 'deleted' && $event->messageId === $messageId);
});

it('authorizes campaign members with view access on the conversation presence channel and rejects outsiders', function () {
    config([
        'broadcasting.default' => 'pusher',
        'broadcasting.connections.pusher.key' => 'test-key',
        'broadcasting.connections.pusher.secret' => 'test-secret',
        'broadcasting.connections.pusher.app_id' => 'test-app-id',
    ]);
    require base_path('routes/channels.php');

    $response = $this->postJson('/broadcasting/auth', [
        'channel_name' => 'presence-conversation.' . $this->conversation->id,
        'socket_id' => '1234.1234',
    ])->assertOk();

    $channelData = json_decode($response->json('channel_data'), true);
    expect($channelData['user_id'])->toBe((string) auth()->id());
    expect($channelData['user_info']['name'])->toBe(auth()->user()->name);

    $outsider = User::factory()->create();
    $this->actingAs($outsider);
    $this->postJson('/broadcasting/auth', [
        'channel_name' => 'presence-conversation.' . $this->conversation->id,
        'socket_id' => '1234.1234',
    ])->assertForbidden();
});

it('evaluates inline /roll and kind=roll messages as immutable roll cards with entity attributes', function () {
    $this->conversation->update(['target_id' => ConversationTarget::entities]);
    $character = Character::factory()->create(['campaign_id' => 1]);
    $entity = $character->entity;
    $this->conversation->participants()->create(['participant_id' => $entity->id, 'participant_type' => $entity->getMorphClass()]);
    Attribute::factory()->create(['entity_id' => $entity->id, 'name' => 'Persuasion', 'value' => '5', 'is_private' => false]);

    $roll = $this->postJson($this->thread, [
        'entity_id' => $entity->id,
        'message' => '/roll 1d20+{Persuasion} Persuasion check',
    ])->assertCreated()
        ->assertJsonPath('data.kind', 'roll')
        ->assertJsonPath('data.can_edit', false)
        ->assertJsonPath('data.metadata.expression', '1d20+{Persuasion}')
        ->assertJsonPath('data.metadata.resolved', '1d20+5')
        ->assertJsonPath('data.metadata.label', 'Persuasion check');

    expect($roll->json('data.metadata.total'))->toBeInt()->toBeBetween(6, 25);

    $this->putJson($this->thread . '/' . $roll->json('data.id'), ['message' => '1d20+99'])
        ->assertForbidden();

    $this->postJson($this->thread, [
        'kind' => 'roll',
        'message' => 'not a valid roll',
    ])->assertUnprocessable()->assertJsonValidationErrors('message');
});

it('keeps whispers and secret rolls private across queries, API, broadcasts, notifications, and channel auth', function () {
    $sender = User::firstOrFail();
    $recipient = User::factory()->create();
    $bystander = User::factory()->create();

    foreach ([$recipient, $bystander] as $member) {
        CampaignUser::create(['campaign_id' => 1, 'user_id' => $member->id]);
        $playerRole = $this->conversation->campaign->roles()->where('is_public', false)->where('is_admin', false)->firstOrFail();
        $playerRole->users()->create(['user_id' => $member->id]);
    }

    $this->conversation->participants()->create(['participant_id' => $sender->id, 'participant_type' => User::class]);
    $this->conversation->participants()->create(['participant_id' => $recipient->id, 'participant_type' => User::class]);
    $this->conversation->participants()->create(['participant_id' => $bystander->id, 'participant_type' => User::class]);

    Event::fake([MessageChanged::class]);
    Notification::fake();

    $whisper = $this->postJson($this->thread, [
        'kind' => 'roll',
        'message' => '1d20+4 Stealth',
        'whisper_user_ids' => [$recipient->id],
    ])->assertCreated()
        ->assertJsonPath('data.is_whisper', true)
        ->assertJsonPath('data.kind', 'roll')
        ->assertJsonPath('data.whisper_recipients.0.id', $recipient->id);

    $whisperId = $whisper->json('data.id');

    Event::assertDispatched(MessageChanged::class, function (MessageChanged $event) use ($sender, $recipient, $whisperId): bool {
        $channels = array_map(fn ($ch) => $ch->name, $event->broadcastOn());

        return $event->messageId === $whisperId
            && in_array('private-conversation.' . $this->conversation->id . '.user.' . $sender->id, $channels, true)
            && in_array('private-conversation.' . $this->conversation->id . '.user.' . $recipient->id, $channels, true)
            && ! in_array('presence-conversation.' . $this->conversation->id, $channels, true);
    });

    Notification::assertSentTo($recipient, Header::class, fn (Header $n) => $n->key === 'conversation.new_message');
    Notification::assertNotSentTo($bystander, Header::class);
    Notification::assertNotSentTo($sender, Header::class);

    // Recipient can see the whisper
    $this->actingAs($recipient);
    $this->getJson($this->thread . '?id=' . $whisperId)->assertOk()->assertJsonCount(1, 'data.messages');

    // Bystander cannot see the whisper in web thread or API v1
    $this->actingAs($bystander);
    $this->getJson($this->thread)->assertOk()->assertJsonCount(0, 'data.messages');
    $this->getJson($this->thread . '?id=' . $whisperId)->assertOk()->assertJsonCount(0, 'data.messages');

    // Private whisper channel auth only allows matching user
    config([
        'broadcasting.default' => 'pusher',
        'broadcasting.connections.pusher.key' => 'test-key',
        'broadcasting.connections.pusher.secret' => 'test-secret',
        'broadcasting.connections.pusher.app_id' => 'test-app-id',
    ]);
    require base_path('routes/channels.php');

    $this->postJson('/broadcasting/auth', [
        'channel_name' => 'private-conversation.' . $this->conversation->id . '.user.' . $bystander->id,
        'socket_id' => '1234.1234',
    ])->assertOk();

    $this->postJson('/broadcasting/auth', [
        'channel_name' => 'private-conversation.' . $this->conversation->id . '.user.' . $recipient->id,
        'socket_id' => '1234.1234',
    ])->assertForbidden();
});

it('exports full conversation participants and visible messages in entity markdown export', function () {
    $this->conversation->update(['target_id' => ConversationTarget::entities]);
    $character = Character::factory()->create(['campaign_id' => 1, 'name' => 'Lyra']);
    $location = Location::factory()->create(['campaign_id' => 1, 'name' => 'Rusty Anchor']);
    $this->conversation->participants()->create([
        'participant_id' => $character->entity->id,
        'participant_type' => $character->entity->getMorphClass(),
    ]);

    $recipient = User::factory()->create();
    $bystander = User::factory()->create();
    $playerRole = $this->conversation->campaign->roles()->where('is_public', false)->where('is_admin', false)->firstOrFail();
    foreach ([$recipient, $bystander] as $member) {
        CampaignUser::create(['campaign_id' => 1, 'user_id' => $member->id]);
        $playerRole->users()->create(['user_id' => $member->id]);
    }

    $this->postJson($this->thread, [
        'kind' => 'scene',
        'message' => 'Arrival',
        'in_game_date' => '14 Mirtul',
        'location_entity_id' => $location->entity->id,
    ])->assertCreated();

    $this->postJson($this->thread, [
        'kind' => 'narrator',
        'message' => 'Rain falls outside.',
    ])->assertCreated();

    $this->postJson($this->thread, [
        'entity_id' => $character->entity->id,
        'message' => '/me draws a blade',
    ])->assertCreated();

    $this->postJson($this->thread, [
        'entity_id' => $character->entity->id,
        'message' => 'I need [location:' . $location->entity->id . '].',
    ])->assertCreated();

    $this->postJson($this->thread, [
        'entity_id' => $character->entity->id,
        'message' => 'Secret GM note',
        'whisper_user_ids' => [$recipient->id],
    ])->assertCreated();

    $exportUrl = route('entities.markdown.export', [$this->conversation->campaign, $this->conversation->entity]);

    $adminMarkdown = $this->get($exportUrl)->assertOk()->getContent();
    expect($adminMarkdown)
        ->toContain('## Participants')
        ->toContain('Lyra')
        ->toContain('## Messages')
        ->toContain('### Arrival — [Rusty Anchor]')
        ->toContain('*(14 Mirtul)*')
        ->toContain('> *Rain falls outside.*')
        ->toContain('draws a blade*')
        ->toContain('I need [Rusty Anchor]')
        ->toContain('Secret GM note');

    $this->actingAs($bystander);
    $bystanderMarkdown = $this->get($exportUrl)->assertOk()->getContent();
    expect($bystanderMarkdown)
        ->toContain('### Arrival — [Rusty Anchor]')
        ->not->toContain('Secret GM note');
});

it('deduplicates unread conversation notifications while keeping read and other-conversation notifications', function () {
    $sender = User::firstOrFail();
    $recipient = User::factory()->create();
    CampaignUser::create(['campaign_id' => 1, 'user_id' => $recipient->id]);
    $adminRole = $this->conversation->campaign->roles()->where('is_admin', true)->firstOrFail();
    $adminRole->users()->create(['user_id' => $recipient->id]);
    $recipient->notifications()->delete();

    $otherConversation = Conversation::factory()->create([
        'campaign_id' => 1,
        'target_id' => ConversationTarget::users,
    ]);

    foreach ([$this->conversation, $otherConversation] as $conv) {
        $conv->participants()->create(['participant_id' => $sender->id, 'participant_type' => User::class]);
        $conv->participants()->create(['participant_id' => $recipient->id, 'participant_type' => User::class]);
    }

    // Send a message in another conversation (unread)
    $this->postJson(route('conversations.conversation_messages.store', [1, $otherConversation]), [
        'message' => 'Other thread',
    ])->assertCreated();

    // Send first message in main conversation and mark it read
    $this->postJson($this->thread, ['message' => 'First'])->assertCreated();
    $recipient->unreadNotifications()->where('data->params->conversation_id', $this->conversation->id)->update(['read_at' => now()]);

    // Send two more messages in main conversation while unread
    $this->postJson($this->thread, ['message' => 'Second'])->assertCreated();
    $this->postJson($this->thread, ['message' => 'Third'])->assertCreated();

    expect($recipient->readNotifications()->count())->toBe(1)
        ->and($recipient->unreadNotifications()->count())->toBe(2)
        ->and($recipient->unreadNotifications()->get()->filter(
            fn ($n) => ($n->data['params']['conversation_id'] ?? null) === $this->conversation->id
        ))->toHaveCount(1);
});
