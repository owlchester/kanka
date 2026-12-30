<?php

use App\Enums\ConversationTarget;
use App\Enums\EntityAssetType;
use App\Facades\CampaignLocalization;
use App\Models\Ability;
use App\Models\Application;
use App\Models\Attribute;
use App\Models\Bookmark;
use App\Models\Calendar;
use App\Models\CalendarWeather;
use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use App\Models\CampaignPermission;
use App\Models\CampaignRole;
use App\Models\CampaignRoleUser;
use App\Models\CampaignSetting;
use App\Models\CampaignStyle;
use App\Models\CampaignUser;
use App\Models\Character;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\EntityAbility;
use App\Models\EntityAsset;
use App\Models\EntityTag;
use App\Models\Image;
use App\Models\Inventory;
use App\Models\Map;
use App\Models\MapMarker;
use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\Quest;
use App\Models\QuestElement;
use App\Models\Relation;
use App\Models\Tag;
use App\Models\Timeline;
use App\Models\TimelineElement;
use App\Models\TimelineEra;
use App\Models\User;
use Database\Seeders\EntityTypesTableSeeder;
use Database\Seeders\VisibilitiesTableSeeder;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;

function createTenantCampaign(User $owner, string $slug): Campaign
{
    $campaign = Campaign::factory()->create([
        'boost_count' => 1,
        'slug' => $slug,
    ]);

    CampaignUser::create([
        'campaign_id' => $campaign->id,
        'user_id' => $owner->id,
    ]);

    CampaignSetting::create([
        'campaign_id' => $campaign->id,
    ]);

    $adminRole = CampaignRole::create([
        'campaign_id' => $campaign->id,
        'name' => 'Owner',
        'is_admin' => true,
    ]);

    CampaignRoleUser::create([
        'campaign_role_id' => $adminRole->id,
        'user_id' => $owner->id,
    ]);

    return $campaign;
}

function createTwoTenantCampaigns($test): array
{
    $test->seed(VisibilitiesTableSeeder::class);
    $test->seed(EntityTypesTableSeeder::class);
    Storage::fake('s3');

    $attacker = User::factory()->create();
    $victim = User::factory()->create();

    $attackerCampaign = createTenantCampaign($attacker, 'attacker-campaign');
    $victimCampaign = createTenantCampaign($victim, 'victim-campaign');

    return [$attacker, $attackerCampaign, $victim, $victimCampaign];
}

it('blocks cross-campaign read, update, and delete on entity sub-resources', function () {
    [$attacker, $attackerCampaign, $victim, $victimCampaign] = createTwoTenantCampaigns($this);

    Passport::actingAs($victim, ['*']);
    CampaignLocalization::forceCampaign($victimCampaign);
    $victimCharacter = Character::factory()->create(['campaign_id' => $victimCampaign->id]);
    $victimTarget = Character::factory()->create(['campaign_id' => $victimCampaign->id]);
    $victimEntity = $victimCharacter->entity;

    $victimAttribute = Attribute::factory()->create([
        'entity_id' => $victimEntity->id,
        'name' => 'Secret Key',
        'value' => 'top-secret',
        'is_private' => true,
    ]);
    $victimInventory = Inventory::create([
        'entity_id' => $victimEntity->id,
        'name' => 'Secret Ring',
        'amount' => 1,
    ]);
    $victimAbility = Ability::factory()->create(['campaign_id' => $victimCampaign->id]);
    $victimEntityAbility = EntityAbility::factory()->create([
        'entity_id' => $victimEntity->id,
        'ability_id' => $victimAbility->id,
    ]);
    $victimEntityAsset = EntityAsset::factory()->create([
        'entity_id' => $victimEntity->id,
        'type_id' => EntityAssetType::alias->value,
        'name' => 'Secret Alias',
    ]);
    $victimTag = Tag::factory()->create(['campaign_id' => $victimCampaign->id]);
    $victimEntityTag = EntityTag::factory()->create([
        'entity_id' => $victimEntity->id,
        'tag_id' => $victimTag->id,
    ]);
    $victimRelation = Relation::factory()->create([
        'campaign_id' => $victimCampaign->id,
        'owner_id' => $victimEntity->id,
        'target_id' => $victimTarget->entity->id,
        'relation' => 'Secret Ally',
    ]);
    $victimPermission = CampaignPermission::create([
        'campaign_id' => $victimCampaign->id,
        'entity_id' => $victimEntity->id,
        'user_id' => $victim->id,
        'action' => CampaignPermission::ACTION_READ,
        'access' => true,
    ]);

    Passport::actingAs($attacker, ['*']);
    CampaignLocalization::forceCampaign($attackerCampaign);
    $attackerEntity = Character::factory()->create(['campaign_id' => $attackerCampaign->id])->entity;
    $attackerTarget = Character::factory()->create(['campaign_id' => $attackerCampaign->id])->entity;
    $attackerAbility = Ability::factory()->create(['campaign_id' => $attackerCampaign->id]);
    $attackerTag = Tag::factory()->create(['campaign_id' => $attackerCampaign->id]);
    $base = "/api/1.0/campaigns/{$attackerCampaign->id}/entities/{$attackerEntity->id}";

    $cases = [
        ["{$base}/attributes/{$victimAttribute->id}", ['name' => 'pwned', 'value' => 'pwned']],
        ["{$base}/inventory/{$victimInventory->id}", ['name' => 'pwned']],
        ["{$base}/entity_abilities/{$victimEntityAbility->id}", ['abilities' => [$attackerAbility->id], 'charges' => 99]],
        ["{$base}/entity_assets/{$victimEntityAsset->id}", ['name' => 'pwned', 'type_id' => EntityAssetType::alias->value]],
        ["{$base}/entity_tags/{$victimEntityTag->id}", ['tag_id' => $attackerTag->id]],
        ["{$base}/relations/{$victimRelation->id}", ['relation' => 'pwned', 'target_id' => $attackerTarget->id]],
        ["{$base}/entity_permissions/{$victimPermission->id}", [['user_id' => $attacker->id, 'access' => false, 'action' => CampaignPermission::ACTION_READ]]],
    ];

    foreach ($cases as [$url, $payload]) {
        $this->getJson($url)->assertNotFound();
        $this->patchJson($url, $payload)->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
    }

    expect($victimAttribute->fresh())
        ->not->toBeNull()
        ->entity_id->toBe($victimEntity->id)
        ->value->toBe('top-secret')
        ->and($victimInventory->fresh())->not->toBeNull()->name->toBe('Secret Ring')
        ->and($victimEntityAbility->fresh())->not->toBeNull()->entity_id->toBe($victimEntity->id)
        ->and($victimEntityAsset->fresh())->not->toBeNull()->name->toBe('Secret Alias')
        ->and($victimEntityTag->fresh())->not->toBeNull()->entity_id->toBe($victimEntity->id)
        ->and($victimRelation->fresh())->not->toBeNull()->relation->toBe('Secret Ally')
        ->and($victimPermission->fresh())->not->toBeNull()->entity_id->toBe($victimEntity->id);
});

it('blocks cross-entity access to relations and attributes within the same campaign', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $entityA = Character::findOrFail(1)->entity;
    $entityB = Character::findOrFail(2)->entity;

    $attribute = Attribute::factory()->create([
        'entity_id' => $entityA->id,
        'name' => 'Entity A Attr',
        'value' => 'original',
    ]);
    $relation = Relation::factory()->create([
        'campaign_id' => 1,
        'owner_id' => $entityA->id,
        'target_id' => $entityB->id,
        'relation' => 'Friend',
    ]);

    foreach (['getJson', 'putJson', 'deleteJson'] as $method) {
        $this->{$method}("/api/1.0/campaigns/1/entities/{$entityB->id}/attributes/{$attribute->id}", ['name' => 'hacked'])
            ->assertNotFound();
        $this->{$method}("/api/1.0/campaigns/1/entities/{$entityB->id}/relations/{$relation->id}", ['relation' => 'hacked'])
            ->assertNotFound();
    }

    expect($attribute->fresh()->name)->toBe('Entity A Attr')
        ->and($relation->fresh()->relation)->toBe('Friend');
});

it('does not allow re-parenting an entity attribute or inventory via update payload', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $entityA = Character::findOrFail(1)->entity;
    $entityB = Character::findOrFail(2)->entity;

    $attribute = Attribute::factory()->create([
        'entity_id' => $entityA->id,
        'name' => 'Strength',
        'value' => '18',
    ]);
    $inventory = Inventory::create([
        'entity_id' => $entityA->id,
        'name' => 'Sword',
        'amount' => 1,
    ]);

    $this->putJson("/api/1.0/campaigns/1/entities/{$entityA->id}/attributes/{$attribute->id}", [
        'name' => 'Strength',
        'value' => '20',
        'entity_id' => $entityB->id,
    ])->assertOk();

    $this->putJson("/api/1.0/campaigns/1/entities/{$entityA->id}/inventory/{$inventory->id}", [
        'name' => 'Longsword',
        'entity_id' => $entityB->id,
    ])->assertOk();

    expect($attribute->fresh()->entity_id)->toBe($entityA->id)
        ->and($inventory->fresh()->entity_id)->toBe($entityA->id);
});

it('blocks cross-campaign read, update, and delete on nested module sub-resources', function () {
    [$attacker, $attackerCampaign, $victim, $victimCampaign] = createTwoTenantCampaigns($this);

    Passport::actingAs($victim, ['*']);
    CampaignLocalization::forceCampaign($victimCampaign);
    $victimCalendar = Calendar::factory()->create(['campaign_id' => $victimCampaign->id]);
    $victimWeather = CalendarWeather::create([
        'calendar_id' => $victimCalendar->id,
        'weather' => 'Storm',
        'year' => 1000,
        'month' => 1,
        'day' => 1,
    ]);

    $victimMap = Map::factory()->create(['campaign_id' => $victimCampaign->id]);
    $victimMarker = MapMarker::factory()->create([
        'map_id' => $victimMap->id,
        'name' => 'Hidden Base',
    ]);

    $victimOrg = Organisation::factory()->create(['campaign_id' => $victimCampaign->id]);
    $victimChar = Character::factory()->create(['campaign_id' => $victimCampaign->id]);
    $victimMember = OrganisationMember::create([
        'organisation_id' => $victimOrg->id,
        'character_id' => $victimChar->id,
        'role' => 'Spy',
    ]);

    $victimQuest = Quest::factory()->create(['campaign_id' => $victimCampaign->id]);
    $victimQuestElement = QuestElement::factory()->create([
        'quest_id' => $victimQuest->id,
        'entity_id' => $victimChar->entity->id,
        'name' => 'Secret Objective',
    ]);

    $victimTimeline = Timeline::factory()->create(['campaign_id' => $victimCampaign->id]);
    $victimEra = TimelineEra::factory()->create([
        'timeline_id' => $victimTimeline->id,
        'name' => 'Secret Age',
    ]);
    $victimTimelineElement = TimelineElement::factory()->create([
        'timeline_id' => $victimTimeline->id,
        'era_id' => $victimEra->id,
        'name' => 'Secret Event',
    ]);

    $victimConversation = Conversation::factory()->create([
        'campaign_id' => $victimCampaign->id,
        'target_id' => ConversationTarget::users->value,
    ]);
    $victimParticipant = ConversationParticipant::factory()->create([
        'conversation_id' => $victimConversation->id,
        'participant_id' => $victim->id,
        'participant_type' => User::class,
    ]);
    $victimMessage = ConversationMessage::factory()->create([
        'conversation_id' => $victimConversation->id,
        'participant_id' => $victim->id,
        'participant_type' => User::class,
        'message' => 'Secret plan',
        'is_whisper' => false,
    ]);

    Passport::actingAs($attacker, ['*']);
    CampaignLocalization::forceCampaign($attackerCampaign);
    $attackerCalendar = Calendar::factory()->create(['campaign_id' => $attackerCampaign->id]);
    $attackerMap = Map::factory()->create(['campaign_id' => $attackerCampaign->id]);
    $attackerOrg = Organisation::factory()->create(['campaign_id' => $attackerCampaign->id]);
    $attackerChar = Character::factory()->create(['campaign_id' => $attackerCampaign->id]);
    $attackerQuest = Quest::factory()->create(['campaign_id' => $attackerCampaign->id]);
    $attackerTimeline = Timeline::factory()->create(['campaign_id' => $attackerCampaign->id]);
    $attackerConversation = Conversation::factory()->create([
        'campaign_id' => $attackerCampaign->id,
        'target_id' => ConversationTarget::users->value,
    ]);

    $base = "/api/1.0/campaigns/{$attackerCampaign->id}";
    $cases = [
        ["{$base}/calendars/{$attackerCalendar->id}/calendar_weather/{$victimWeather->id}", ['weather' => 'pwned', 'year' => 1000, 'month' => 1, 'day' => 1]],
        ["{$base}/maps/{$attackerMap->id}/map_markers/{$victimMarker->id}", ['name' => 'pwned', 'longitude' => 1, 'latitude' => 1]],
        ["{$base}/organisations/{$attackerOrg->id}/organisation_members/{$victimMember->id}", ['character_id' => $attackerChar->id, 'role' => 'pwned']],
        ["{$base}/quests/{$attackerQuest->id}/quest_elements/{$victimQuestElement->id}", ['name' => 'pwned']],
        ["{$base}/timelines/{$attackerTimeline->id}/timeline_eras/{$victimEra->id}", ['name' => 'pwned']],
        ["{$base}/timelines/{$attackerTimeline->id}/timeline_elements/{$victimTimelineElement->id}", ['name' => 'pwned']],
        ["{$base}/conversations/{$attackerConversation->id}/conversation_participants/{$victimParticipant->id}", ['user_id' => $attacker->id]],
        ["{$base}/conversations/{$attackerConversation->id}/conversation_messages/{$victimMessage->id}", ['message' => 'pwned', 'user_id' => $attacker->id]],
    ];

    foreach ($cases as [$url, $payload]) {
        $this->getJson($url)->assertNotFound();
        $this->patchJson($url, $payload)->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
    }

    expect($victimWeather->fresh())->not->toBeNull()->weather->toBe('Storm')
        ->and($victimMarker->fresh())->not->toBeNull()->name->toBe('Hidden Base')
        ->and($victimMember->fresh())->not->toBeNull()->role->toBe('Spy')
        ->and($victimQuestElement->fresh())->not->toBeNull()->name->toBe('Secret Objective')
        ->and($victimEra->fresh())->not->toBeNull()->name->toBe('Secret Age')
        ->and($victimTimelineElement->fresh())->not->toBeNull()->name->toBe('Secret Event')
        ->and($victimParticipant->fresh())->not->toBeNull()->conversation_id->toBe($victimConversation->id)
        ->and($victimMessage->fresh())->not->toBeNull()->message->toBe('Secret plan');
});

it('blocks cross-campaign access on campaign-level API resources', function () {
    [$attacker, $attackerCampaign, $victim, $victimCampaign] = createTwoTenantCampaigns($this);

    Passport::actingAs($victim, ['*']);
    CampaignLocalization::forceCampaign($victimCampaign);
    $victimBookmark = Bookmark::factory()->create(['campaign_id' => $victimCampaign->id, 'name' => 'Secret Bookmark']);
    $victimWidget = CampaignDashboardWidget::factory()->create(['campaign_id' => $victimCampaign->id]);
    $victimStyle = CampaignStyle::factory()->create(['campaign_id' => $victimCampaign->id, 'name' => 'Secret Style']);
    $victimImage = Image::factory()->create(['campaign_id' => $victimCampaign->id, 'name' => 'Secret Image']);
    $victimApplication = new Application;
    $victimApplication->campaign_id = $victimCampaign->id;
    $victimApplication->user_id = $victim->id;
    $victimApplication->text = 'Please let me in';
    $victimApplication->save();

    Passport::actingAs($attacker, ['*']);
    CampaignLocalization::forceCampaign($attackerCampaign);
    $base = "/api/1.0/campaigns/{$attackerCampaign->id}";

    foreach (['getJson', 'patchJson', 'deleteJson'] as $method) {
        $this->{$method}("{$base}/bookmarks/{$victimBookmark->id}", ['name' => 'pwned', 'entity_type_id' => 1])->assertNotFound();
        $this->{$method}("{$base}/campaign_dashboard_widgets/{$victimWidget->id}", ['widget' => 'preview'])->assertNotFound();
        $this->{$method}("{$base}/campaign_styles/{$victimStyle->id}", ['name' => 'pwned', 'css' => 'body{}'])->assertNotFound();
        $this->{$method}("{$base}/images/{$victimImage->id}", ['name' => 'pwned'])->assertNotFound();
    }

    $this->getJson("{$base}/applications/{$victimApplication->id}")->assertNotFound();
    $this->postJson("{$base}/applications/{$victimApplication->id}/reject", ['reason' => 'pwned'])->assertNotFound();
    $this->postJson("{$base}/applications/{$victimApplication->id}/approve", [
        'role_id' => $attackerCampaign->roles()->first()->id,
    ])->assertNotFound();

    expect($victimBookmark->fresh())->not->toBeNull()->name->toBe('Secret Bookmark')
        ->and($victimWidget->fresh())->not->toBeNull()
        ->and($victimStyle->fresh())->not->toBeNull()->name->toBe('Secret Style')
        ->and($victimImage->fresh())->not->toBeNull()->name->toBe('Secret Image')
        ->and($victimApplication->fresh())->not->toBeNull();
});
