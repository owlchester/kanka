<?php

use App\Enums\CampaignExportStatus;
use App\Enums\CampaignVisibility;
use App\Enums\EntityTypeCode;
use App\Events\Whiteboards\Updated;
use App\Facades\CampaignLocalization;
use App\Jobs\TestWebhookJob;
use App\Models\Ability;
use App\Models\Attribute;
use App\Models\AttributeTemplate;
use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use App\Models\CampaignExport;
use App\Models\CampaignPermission;
use App\Models\CampaignRole;
use App\Models\CampaignRoleUser;
use App\Models\CampaignSetting;
use App\Models\CampaignUser;
use App\Models\Character;
use App\Models\EntityAbility;
use App\Models\Event;
use App\Models\Inventory;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Models\Webhook;
use App\Models\Whiteboard;
use Database\Seeders\EntityTypesTableSeeder;
use Database\Seeders\VisibilitiesTableSeeder;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;

function setupApiCampaign(User $owner, bool $boosted = true, string $slug = 'api-test'): array
{
    $campaign = Campaign::factory()->create([
        'boost_count' => $boosted ? 4 : 0,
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
        'name' => 'Admin',
        'is_admin' => true,
    ]);

    $publicRole = CampaignRole::create([
        'campaign_id' => $campaign->id,
        'name' => 'Public',
        'is_public' => true,
    ]);

    CampaignRoleUser::create([
        'campaign_role_id' => $adminRole->id,
        'user_id' => $owner->id,
    ]);

    return [$campaign, $adminRole, $publicRole];
}

beforeEach(function () {
    $this->seed(EntityTypesTableSeeder::class);
    $this->seed(VisibilitiesTableSeeder::class);
});

it('supports whiteboards CRUD plus shapes and strokes', function () {
    EventFacade::fake([Updated::class]);
    $user = User::factory()->create();
    [$campaign] = setupApiCampaign($user, true, 'wb-test');

    Passport::actingAs($user, ['*']);
    CampaignLocalization::forceCampaign($campaign);

    // Create whiteboard
    $create = $this->postJson("/api/1.0/campaigns/{$campaign->id}/whiteboards", [
        'name' => 'Tactical Map',
        'entry' => '<p>Plan</p>',
    ]);
    $create->assertStatus(201)->assertJsonPath('data.name', 'Tactical Map');
    $whiteboardId = $create->json('data.id');

    // Index & Show
    $this->getJson("/api/1.0/campaigns/{$campaign->id}/whiteboards")
        ->assertOk()
        ->assertJsonCount(1, 'data');
    $this->getJson("/api/1.0/campaigns/{$campaign->id}/whiteboards/{$whiteboardId}")
        ->assertOk()
        ->assertJsonPath('data.id', $whiteboardId);

    // Update
    $this->patchJson("/api/1.0/campaigns/{$campaign->id}/whiteboards/{$whiteboardId}", [
        'name' => 'Updated Plan',
    ])->assertOk()->assertJsonPath('data.name', 'Updated Plan');

    // Shapes CRUD + strokes
    $shapeResp = $this->postJson("/api/1.0/campaigns/{$campaign->id}/whiteboards/{$whiteboardId}/shapes", [
        'type' => 'drawing',
        'x' => 10,
        'y' => 20,
        'width' => 100,
        'height' => 50,
    ]);
    $shapeResp->assertStatus(201)->assertJsonPath('data.type', 'drawing');
    $shapeId = $shapeResp->json('data.id');

    $this->getJson("/api/1.0/campaigns/{$campaign->id}/whiteboards/{$whiteboardId}/shapes")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->patchJson("/api/1.0/campaigns/{$campaign->id}/whiteboards/{$whiteboardId}/shapes/{$shapeId}", [
        'x' => 42,
    ])->assertOk();

    $strokeResp = $this->postJson("/api/1.0/campaigns/{$campaign->id}/whiteboards/{$whiteboardId}/shapes/{$shapeId}/strokes", [
        'points' => [0, 0, 10, 10],
        'fill' => '#ff0000',
        'width' => 3,
    ]);
    $strokeResp->assertStatus(201);
    $strokeId = $strokeResp->json('data.id');

    $this->deleteJson("/api/1.0/campaigns/{$campaign->id}/whiteboards/{$whiteboardId}/shapes/{$shapeId}/strokes/{$strokeId}")
        ->assertNoContent();
    $this->deleteJson("/api/1.0/campaigns/{$campaign->id}/whiteboards/{$whiteboardId}/shapes/{$shapeId}")
        ->assertNoContent();
    $this->deleteJson("/api/1.0/campaigns/{$campaign->id}/whiteboards/{$whiteboardId}")
        ->assertNoContent();
});

it('supports campaign exports, imports prepare, and entity exports', function () {
    Storage::fake('s3');
    $user = User::factory()->create();
    [$campaign] = setupApiCampaign($user, true, 'export-test');

    Passport::actingAs($user, ['*']);
    CampaignLocalization::forceCampaign($campaign);

    $export = CampaignExport::create([
        'campaign_id' => $campaign->id,
        'created_by' => $user->id,
        'type' => 1,
        'size' => 1024,
        'status' => CampaignExportStatus::finished,
        'path' => 'exports/test.zip',
    ]);

    $this->getJson("/api/1.0/campaigns/{$campaign->id}/exports")
        ->assertOk()
        ->assertJsonCount(1, 'data');
    $this->getJson("/api/1.0/campaigns/{$campaign->id}/exports/{$export->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $export->id);
    $this->getJson("/api/1.0/campaigns/{$campaign->id}/exports/{$export->id}/download")
        ->assertOk()
        ->assertJsonStructure(['url']);

    // Imports
    $prepare = $this->postJson("/api/1.0/campaigns/{$campaign->id}/imports/prepare");
    $prepare->assertStatus(201);
    $importId = $prepare->json('data.id');

    $this->getJson("/api/1.0/campaigns/{$campaign->id}/imports/{$importId}")
        ->assertOk()
        ->assertJsonPath('data.id', $importId);

    // Single entity exports
    $character = Character::factory()->create(['campaign_id' => $campaign->id]);
    $entity = $character->entity;

    $this->getJson("/api/1.0/campaigns/{$campaign->id}/entities/{$entity->id}/export/json")
        ->assertOk();
    $this->get("/api/1.0/campaigns/{$campaign->id}/entities/{$entity->id}/export/markdown", [
        'Accept' => 'text/markdown',
    ])->assertOk();
    $this->get("/api/1.0/campaigns/{$campaign->id}/entities/{$entity->id}/export/html")
        ->assertOk();
});

it('supports webhooks CRUD, toggle, and test', function () {
    Queue::fake();
    $user = User::factory()->create();
    [$campaign] = setupApiCampaign($user, true, 'webhook-test');

    Passport::actingAs($user, ['*']);
    CampaignLocalization::forceCampaign($campaign);

    $webhook = new Webhook([
        'action' => 1,
        'type' => 2,
        'url' => 'https://example.com/hook',
        'status' => 1,
    ]);
    $webhook->campaign_id = $campaign->id;
    $webhook->save();

    $this->getJson("/api/1.0/campaigns/{$campaign->id}/webhooks")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson("/api/1.0/campaigns/{$campaign->id}/webhooks/{$webhook->id}")
        ->assertOk()
        ->assertJsonPath('data.url', 'https://example.com/hook');

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/webhooks/{$webhook->id}/toggle")
        ->assertOk()
        ->assertJsonPath('data.status', false);

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/webhooks/{$webhook->id}/test")
        ->assertOk()
        ->assertJsonPath('success', true);

    Queue::assertPushed(TestWebhookJob::class);

    $this->deleteJson("/api/1.0/campaigns/{$campaign->id}/webhooks/{$webhook->id}")
        ->assertNoContent();
});

it('supports dashboards CRUD and widget reordering', function () {
    $user = User::factory()->create();
    [$campaign, $adminRole] = setupApiCampaign($user, true, 'dash-test');

    Passport::actingAs($user, ['*']);
    CampaignLocalization::forceCampaign($campaign);

    $create = $this->postJson("/api/1.0/campaigns/{$campaign->id}/dashboards", [
        'name' => 'GM Dashboard',
        'roles' => [$adminRole->id => 'default'],
    ]);
    $create->assertStatus(201)->assertJsonPath('data.name', 'GM Dashboard');
    $dashboardId = $create->json('data.id');

    $this->getJson("/api/1.0/campaigns/{$campaign->id}/dashboards")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->putJson("/api/1.0/campaigns/{$campaign->id}/dashboards/{$dashboardId}", [
        'name' => 'Updated GM Dashboard',
        'roles' => [$adminRole->id => 'visible'],
    ])->assertOk()->assertJsonPath('data.name', 'Updated GM Dashboard');

    $w1 = CampaignDashboardWidget::create([
        'campaign_id' => $campaign->id,
        'dashboard_id' => $dashboardId,
        'widget' => 'recent',
        'position' => 0,
    ]);
    $w2 = CampaignDashboardWidget::create([
        'campaign_id' => $campaign->id,
        'dashboard_id' => $dashboardId,
        'widget' => 'recent',
        'position' => 1,
    ]);

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/campaign_dashboard_widgets/reorder", [
        'widgets' => [$w2->id, $w1->id],
    ])->assertOk()->assertJsonPath('success', true);

    expect($w2->refresh()->position)->toBe(0);
    expect($w1->refresh()->position)->toBe(1);

    $this->deleteJson("/api/1.0/campaigns/{$campaign->id}/dashboards/{$dashboardId}")
        ->assertNoContent();
});

it('supports campaign invites, roles with free campaign limits, role permissions, and campaign defaults', function () {
    $user = User::factory()->create();
    [$freeCampaign] = setupApiCampaign($user, false, 'free-roles');

    Passport::actingAs($user, ['*']);
    CampaignLocalization::forceCampaign($freeCampaign);

    // Roles CRUD + free campaign limit check
    $limit = (int) config('limits.campaigns.roles');
    // Currently 2 roles (Admin + Public). Create roles up to limit.
    $createdRoleId = null;
    while ($freeCampaign->roles()->count() < $limit) {
        $resp = $this->postJson("/api/1.0/campaigns/{$freeCampaign->id}/roles", [
            'name' => 'Player ' . $freeCampaign->roles()->count(),
        ]);
        $resp->assertStatus(201);
        $createdRoleId = $resp->json('data.id');
    }

    // Next role must be blocked by free campaign role limit
    $this->postJson("/api/1.0/campaigns/{$freeCampaign->id}/roles", [
        'name' => 'Overflow Role',
    ])->assertStatus(403);

    // Update role
    $this->putJson("/api/1.0/campaigns/{$freeCampaign->id}/roles/{$createdRoleId}", [
        'name' => 'Renamed Player',
    ])->assertOk()->assertJsonPath('data.name', 'Renamed Player');

    // Role-level permissions
    $charTypeId = EntityTypeCode::Character->id();
    $this->putJson("/api/1.0/campaigns/{$freeCampaign->id}/roles/{$createdRoleId}/permissions", [
        'permissions' => [
            ['entity_type_id' => $charTypeId, 'action' => CampaignPermission::ACTION_READ],
        ],
    ])->assertOk()->assertJsonCount(1, 'data');

    $this->getJson("/api/1.0/campaigns/{$freeCampaign->id}/roles/{$createdRoleId}/permissions")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->postJson("/api/1.0/campaigns/{$freeCampaign->id}/roles/{$createdRoleId}/permissions/toggle", [
        'entity_type_id' => $charTypeId,
        'action' => CampaignPermission::ACTION_READ,
    ])->assertOk()->assertJsonPath('enabled', false);

    // Campaign Invites
    $inviteResp = $this->postJson("/api/1.0/campaigns/{$freeCampaign->id}/invites", [
        'role_id' => $createdRoleId,
        'validity' => 1,
    ]);
    $inviteResp->assertStatus(201)->assertJsonPath('data.role_id', $createdRoleId);
    $inviteId = $inviteResp->json('data.id');

    $this->getJson("/api/1.0/campaigns/{$freeCampaign->id}/invites")
        ->assertOk()
        ->assertJsonCount(1, 'data');
    $this->deleteJson("/api/1.0/campaigns/{$freeCampaign->id}/invites/{$inviteId}")
        ->assertNoContent();

    // Delete role
    $this->deleteJson("/api/1.0/campaigns/{$freeCampaign->id}/roles/{$createdRoleId}")
        ->assertNoContent();

    // Campaign Defaults
    $this->getJson("/api/1.0/campaigns/{$freeCampaign->id}/defaults")
        ->assertOk()
        ->assertJsonStructure(['data' => ['entity_visibility', 'entity_personality_visibility', 'settings', 'ui_settings']]);

    $this->patchJson("/api/1.0/campaigns/{$freeCampaign->id}/defaults", [
        'entity_visibility' => true,
        'settings' => ['default_visibility' => 'admin'],
    ])->assertOk()
        ->assertJsonPath('data.entity_visibility', true)
        ->assertJsonPath('data.settings.default_visibility', 'admin');
});

it('supports event participants & groups, applying attribute templates, and ability charges', function () {
    $user = User::factory()->create();
    [$campaign] = setupApiCampaign($user, true, 'entity-sub-test');

    Passport::actingAs($user, ['*']);
    CampaignLocalization::forceCampaign($campaign);

    $event = Event::factory()->create(['campaign_id' => $campaign->id]);
    $character = Character::factory()->create(['campaign_id' => $campaign->id]);

    // Event group + participant
    $groupResp = $this->postJson("/api/1.0/campaigns/{$campaign->id}/events/{$event->id}/groups", [
        'name' => 'Defenders',
    ]);
    $groupResp->assertStatus(201)->assertJsonPath('data.name', 'Defenders');
    $groupId = $groupResp->json('data.id');

    $partResp = $this->postJson("/api/1.0/campaigns/{$campaign->id}/events/{$event->id}/participants", [
        'entity_id' => $character->entity->id,
        'group_id' => $groupId,
        'role' => 'Commander',
    ]);
    $partResp->assertStatus(201)->assertJsonPath('data.role', 'Commander');
    $participantId = $partResp->json('data.id');

    $this->getJson("/api/1.0/campaigns/{$campaign->id}/events/{$event->id}/participants")
        ->assertOk();

    $this->deleteJson("/api/1.0/campaigns/{$campaign->id}/events/{$event->id}/participants/{$participantId}")
        ->assertNoContent();
    $this->deleteJson("/api/1.0/campaigns/{$campaign->id}/events/{$event->id}/groups/{$groupId}")
        ->assertNoContent();

    // Apply attribute template
    $template = AttributeTemplate::factory()->create(['campaign_id' => $campaign->id]);
    Attribute::factory()->create([
        'entity_id' => $template->entity->id,
        'name' => 'HP',
        'value' => '100',
    ]);

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/entities/{$character->entity->id}/attribute-template", [
        'template_id' => $template->id,
    ])->assertOk()->assertJsonPath('success', true);

    expect($character->entity->attributes()->where('name', 'HP')->exists())->toBeTrue();

    // Ability charges use & reset
    $ability = Ability::factory()->create(['campaign_id' => $campaign->id, 'charges' => 3]);
    $entityAbility = EntityAbility::factory()->create([
        'entity_id' => $character->entity->id,
        'ability_id' => $ability->id,
        'charges' => 0,
    ]);

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/entities/{$character->entity->id}/entity_abilities/{$entityAbility->id}/use", [
        'used' => 2,
    ])->assertOk()->assertJsonPath('success', true);

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/entities/{$character->entity->id}/entity_abilities/reset")
        ->assertOk()
        ->assertJsonPath('success', true);
});

it('supports inventory workspace actions, post actions, and bulk operations', function () {
    $user = User::factory()->create();
    [$campaign] = setupApiCampaign($user, true, 'inv-post-bulk-test');

    Passport::actingAs($user, ['*']);
    CampaignLocalization::forceCampaign($campaign);

    $charA = Character::factory()->create(['campaign_id' => $campaign->id]);
    $charB = Character::factory()->create(['campaign_id' => $campaign->id]);

    // Inventory actions
    $inv1 = Inventory::create([
        'entity_id' => $charA->entity->id,
        'name' => 'Healing Potion',
        'amount' => 3,
        'position' => 'Backpack',
    ]);
    $inv2 = Inventory::create([
        'entity_id' => $charA->entity->id,
        'name' => 'Rope',
        'amount' => 1,
        'position' => 'Backpack',
    ]);

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/entities/{$charA->entity->id}/inventory/reorder", [
        'items' => [
            ['id' => $inv2->id, 'position' => 'Backpack', 'sort_order' => 0],
            ['id' => $inv1->id, 'position' => 'Backpack', 'sort_order' => 1],
        ],
    ])->assertOk()->assertJsonPath('success', true);

    $this->patchJson("/api/1.0/campaigns/{$campaign->id}/entities/{$charA->entity->id}/inventory/sections/rename", [
        'from' => 'Backpack',
        'to' => 'Satchel',
    ])->assertOk()->assertJsonPath('data.to', 'Satchel');

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/entities/{$charA->entity->id}/inventory/transfer/preview", [
        'target_entity_id' => $charB->entity->id,
        'items' => [['id' => $inv1->id, 'amount' => 1]],
    ])->assertOk();

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/entities/{$charA->entity->id}/inventory/transfer", [
        'target_entity_id' => $charB->entity->id,
        'items' => [['id' => $inv1->id, 'amount' => 1]],
    ])->assertOk();

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/entities/{$charA->entity->id}/inventory/{$inv2->id}/promote")
        ->assertOk();

    // Post actions
    $post = Post::create([
        'entity_id' => $charA->entity->id,
        'name' => 'Backstory',
        'entry' => '<p>Once upon a time</p>',
        'visibility_id' => 1,
        'position' => 0,
    ]);

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/entities/{$charA->entity->id}/posts/{$post->id}/template")
        ->assertOk();

    $this->patchJson("/api/1.0/campaigns/{$campaign->id}/entities/{$charA->entity->id}/posts/{$post->id}/visibility", [
        'visibility_id' => 3,
    ])->assertOk()->assertJsonPath('data.visibility_id', 3);

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/entities/{$charA->entity->id}/posts/{$post->id}/move", [
        'entity' => $charB->entity->id,
    ])->assertOk()->assertJsonPath('data.entity_id', $charB->entity->id);

    // Bulk operations
    $charC = Character::factory()->create(['campaign_id' => $campaign->id]);
    $template = AttributeTemplate::factory()->create(['campaign_id' => $campaign->id]);
    Attribute::factory()->create(['entity_id' => $template->entity->id, 'name' => 'Armor', 'value' => '15']);

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/bulk/templates", [
        'entities' => [$charC->entity->id],
        'template_id' => $template->id,
    ])->assertOk()->assertJsonPath('count', 1);

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/bulk/transform", [
        'entities' => [$charC->entity->id],
        'target' => EntityTypeCode::Note->id(),
    ])->assertOk()->assertJsonPath('count', 1);

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/bulk/delete", [
        'entities' => [$charC->entity->id],
        'entity_type_id' => EntityTypeCode::Note->id(),
    ])->assertOk()->assertJsonPath('count', 1);
});

it('supports tag transfers, campaign visibility update, and role member management', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    [$campaign] = setupApiCampaign($owner, true, 'tag-vis-role-test');

    CampaignUser::create([
        'campaign_id' => $campaign->id,
        'user_id' => $member->id,
    ]);

    $playerRole = CampaignRole::create([
        'campaign_id' => $campaign->id,
        'name' => 'Players',
        'is_admin' => false,
    ]);

    Passport::actingAs($owner, ['*']);
    CampaignLocalization::forceCampaign($campaign);

    // Campaign visibility via campaign edit endpoint (premium allows unlisted; free blocks unlisted with 403)
    $this->patchJson("/api/1.0/campaigns/{$campaign->id}", [
        'visibility_id' => CampaignVisibility::unlisted->value,
    ])->assertOk();
    expect($campaign->refresh()->visibility_id)->toBe(CampaignVisibility::unlisted);

    $this->patchJson("/api/1.0/campaigns/{$campaign->id}", [
        'visibility_id' => CampaignVisibility::public->value,
    ])->assertOk();
    expect($campaign->refresh()->visibility_id)->toBe(CampaignVisibility::public);

    [$freeCampaign] = setupApiCampaign($owner, false, 'free-vis-test');
    CampaignLocalization::forceCampaign($freeCampaign);
    $this->patchJson("/api/1.0/campaigns/{$freeCampaign->id}", [
        'visibility_id' => CampaignVisibility::unlisted->value,
    ])->assertStatus(403);
    expect($freeCampaign->refresh()->visibility_id)->not->toBe(CampaignVisibility::unlisted);
    CampaignLocalization::forceCampaign($campaign);

    // Role member management (add / list / remove)
    $this->postJson("/api/1.0/campaigns/{$campaign->id}/roles/{$playerRole->id}/users", [
        'user_id' => $member->id,
    ])->assertStatus(201);

    $this->getJson("/api/1.0/campaigns/{$campaign->id}/roles/{$playerRole->id}/users")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->deleteJson("/api/1.0/campaigns/{$campaign->id}/roles/{$playerRole->id}/users/{$member->id}")
        ->assertOk();

    // Tag transfers (entities & posts)
    $tagA = Tag::factory()->create(['campaign_id' => $campaign->id]);
    $tagB = Tag::factory()->create(['campaign_id' => $campaign->id]);
    $char = Character::factory()->create(['campaign_id' => $campaign->id]);
    $char->entity->tags()->attach($tagA->id);

    $post = Post::create([
        'entity_id' => $char->entity->id,
        'name' => 'Tagged Post',
        'entry' => '<p>Body</p>',
        'visibility_id' => 1,
        'position' => 0,
    ]);
    $post->tags()->attach($tagA->id);

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/tags/{$tagA->id}/transfer", [
        'tag_id' => $tagB->id,
    ])->assertOk()->assertJsonPath('success', true);

    expect($char->entity->refresh()->tags()->where('tags.id', $tagB->id)->exists())->toBeTrue();

    $this->postJson("/api/1.0/campaigns/{$campaign->id}/tags/{$tagA->id}/transfer-posts", [
        'tag_id' => $tagB->id,
    ])->assertOk()->assertJsonPath('success', true);

    expect($post->refresh()->tags()->where('tags.id', $tagB->id)->exists())->toBeTrue();
});
