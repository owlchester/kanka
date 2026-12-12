<?php

use App\Enums\CampaignVisibility;
use App\Enums\ConversationMessageKind;
use App\Enums\ConversationTarget;
use App\Http\Middleware\ReplicationSwitcher;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Image;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->asUser()->withCampaign(['visibility_id' => CampaignVisibility::public]);
    $this->conversation = Conversation::factory()->create([
        'campaign_id' => 1,
        'target_id' => ConversationTarget::entities,
    ]);
    $this->thread = route('conversations.conversation_messages.index', [1, $this->conversation]);
    $this->transcript = route('entities.html-export', [1, $this->conversation->entity]);
});

it('returns cinematic artwork without a fallback and character tooltip URLs only for visible links', function () {
    config(['thumbor.key' => 'local', 'thumbor.url' => 'https://thumbor.example/']);
    $harbour = Location::factory()->create(['campaign_id' => 1])->entity;
    $harbour->update(['image_path' => 'locations/harbour-portrait.jpg', 'header_image' => 'locations/harbour-panorama.jpg']);
    $road = Location::factory()->create(['campaign_id' => 1])->entity;
    $vault = Location::factory()->create(['campaign_id' => 1, 'is_private' => true])->entity;
    $vault->update(['image_path' => 'locations/vault.jpg']);
    $character = Character::factory()->create(['campaign_id' => 1])->entity;
    $privateCharacter = Character::factory()->create(['campaign_id' => 1, 'is_private' => true])->entity;
    foreach ([$harbour, $road, $vault] as $location) {
        ConversationMessage::factory()->for($this->conversation)->create([
            'kind' => ConversationMessageKind::Scene,
            'participant_id' => null,
            'participant_type' => null,
            'location_entity_id' => $location->id,
        ]);
    }
    foreach ([$character, $privateCharacter] as $speaker) {
        ConversationMessage::factory()->for($this->conversation)->for($speaker, 'participant')->create();
    }

    $this->asPlayer();
    $this->getJson($this->thread)->assertOk()
        ->assertJsonPath('data.messages.0.location.artwork', 'https://thumbor.example/unsafe/1200x675/smart/testing/locations%2Fharbour-panorama.jpg')
        ->assertJsonPath('data.messages.1.location.id', $road->id)
        ->assertJsonPath('data.messages.1.location.artwork', null)
        ->assertJsonPath('data.messages.2.location', null)
        ->assertJsonPath('data.messages.3.entity_tooltip', route('entities.tooltip', [$this->conversation->campaign, $character]))
        ->assertJsonPath('data.messages.4.entity_tooltip', null)
        ->assertJsonPath('data.messages.4.entity', null)
        ->assertJsonPath('data.messages.4.avatar', null);
});

it('loads gallery scene artwork in batches rather than one query per location', function () {
    $locations = Location::factory()->count(4)->create(['campaign_id' => 1]);
    $headerIds = [];
    foreach ($locations as $location) {
        $header = Image::factory()->create(['campaign_id' => 1]);
        $headerIds[] = $header->id;
        $location->entity->update(['header_uuid' => $header->id]);
        ConversationMessage::factory()->for($this->conversation)->create([
            'kind' => ConversationMessageKind::Scene,
            'participant_id' => null,
            'participant_type' => null,
            'location_entity_id' => $location->entity->id,
        ]);
    }

    DB::enableQueryLog();
    try {
        $response = $this->getJson($this->thread)->assertOk()->assertJsonCount(4, 'data.messages');
        $imageQueries = collect(DB::getQueryLog())->filter(
            fn ($query) => str_contains($query['query'], 'from "images"')
                && array_intersect($headerIds, $query['bindings']) !== []
        );
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }
    expect($imageQueries)->toHaveCount(1);
    foreach ($response->json('data.messages') as $message) {
        expect($message['location']['artwork'])->toBeString()->not->toBeEmpty();
    }
});

it('prints the full ordered history with safe formatting, scene details, and accessible entity mentions', function () {
    $character = Character::factory()->create(['campaign_id' => 1, 'name' => 'Lyra'])->entity;
    $vault = Location::factory()->create(['campaign_id' => 1, 'name' => 'Invisible Astral Vault', 'is_private' => true])->entity;
    $harbour = Location::factory()->create(['campaign_id' => 1, 'name' => 'Lantern Harbour'])->entity;
    ConversationMessage::factory()->for($this->conversation)->create([
        'kind' => ConversationMessageKind::Scene,
        'participant_id' => null,
        'participant_type' => null,
        'location_entity_id' => $harbour->id,
        'message' => 'The First Crossing',
        'in_game_date' => '15 Mirtul',
    ]);
    ConversationMessage::factory()->count(200)->for($this->conversation)->for($character, 'participant')->create();
    ConversationMessage::factory()->for($this->conversation)->for($character, 'participant')->create([
        'message' => "/me **waves** to [location:{$harbour->id}] and [location:{$vault->id}]. <script>no()</script>",
    ]);
    ConversationMessage::factory()->for($this->conversation)->for($character, 'participant')->create([
        'kind' => ConversationMessageKind::Roll,
        'message' => '1d20 Navigation',
        'metadata' => ['label' => 'Navigation', 'expression' => '1d20', 'total' => 17],
    ]);

    $this->asPlayer();
    $this->get($this->transcript)->assertOk()
        ->assertSeeInOrder(['The First Crossing', '15 Mirtul', 'waves', 'Navigation'])
        ->assertSee('<strong>waves</strong>', false)
        ->assertSee('class="entity-mention text-link"', false)
        ->assertSee('= 17')
        ->assertDontSee('Invisible Astral Vault')
        ->assertDontSee('/me ')
        ->assertDontSee('<script>no()</script>', false)
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('prints a whisper only for its sender and recipients, not bystanders or guests', function () {
    $sender = auth()->user();
    $recipient = User::factory()->create(['name' => 'Captain Arin']);
    $message = ConversationMessage::factory()->for($this->conversation)->for($sender, 'participant')->create([
        'message' => 'Private orders for the captain',
        'created_by' => $sender->id,
        'is_whisper' => true,
    ]);
    $message->recipients()->attach($recipient);

    $this->get($this->transcript)->assertOk()
        ->assertSee('Private orders for the captain')
        ->assertSee('Captain Arin');
    $this->actingAs($recipient)->get($this->transcript)->assertOk()->assertSee('Private orders for the captain');
    $this->asPlayer()->get($this->transcript)->assertOk()->assertDontSee('Private orders for the captain');
    auth()->forgetGuards();
    auth()->shouldUse('web');
    $this->withoutMiddleware(ReplicationSwitcher::class);
    $this->get($this->transcript)->assertOk()->assertDontSee('Private orders for the captain');
});

it('uses the selected conversation style in an empty printable transcript', function (string $style) {
    $this->conversation->update(['style' => $style]);

    $this->get($this->transcript)->assertOk()
        ->assertSee('class="sheet sheet--' . $style . '"', false)
        ->assertSee(__('conversations.messages.empty'));
})->with(['chat', 'letter', 'script']);

it('prints the reader’s current style without changing the conversation default', function () {
    $this->conversation->update(['style' => 'letter']);
    $this->get($this->transcript . '?style=script')->assertOk()->assertSee('sheet--script"', false);
    $this->get($this->transcript . '?style=invalid')->assertOk()->assertSee('sheet--letter"', false);
});

it('does not print private conversations or records from another campaign', function () {
    $this->conversation->entity->update(['is_private' => true]);
    $otherCampaign = Campaign::factory()->create();
    $foreign = Conversation::factory()->create(['campaign_id' => $otherCampaign->id]);
    $foreignTranscript = route('entities.html-export', [1, $foreign->entity]);

    $this->asPlayer();
    $this->get($this->transcript)->assertNotFound();
    $this->get($foreignTranscript)->assertNotFound();
});
