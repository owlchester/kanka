<?php

use App\Enums\AttributeType;
use App\Enums\Visibility;
use App\Facades\CampaignLocalization;
use App\Mcp\Servers\KankaServer;
use App\Mcp\Tools\CreateEntityAttributeTool;
use App\Mcp\Tools\DeleteEntityAttributeTool;
use App\Mcp\Tools\DeleteEntityPostTool;
use App\Mcp\Tools\DeleteEntityTool;
use App\Mcp\Tools\UpdateEntityAttributeTool;
use App\Mcp\Tools\UpdateEntityPostTool;
use App\Mcp\Tools\UpdateEntityTool;
use App\Models\Attribute;
use App\Models\CampaignUser;
use App\Models\Character;
use App\Models\Location;
use App\Models\Pledge;
use App\Models\Post;
use App\Models\User;
use App\Services\Permissions\EntityPermission as EntityPermissionService;

beforeEach(function () {
    config(['mcp.enabled' => true]);
});

it('updates an entity including replace and append entry modes and character fields', function () {
    $this->asUser()->withCampaign();
    $character = Character::factory()->create([
        'campaign_id' => 1,
        'name' => 'Captain Vane',
        'title' => 'First Mate',
        'age' => '34',
        'sex' => 'Male',
        'pronouns' => 'he/him',
    ]);
    $entity = $character->entity;
    $entity->entry = '<p>Original bio.</p>';
    $entity->save();

    KankaServer::actingAs(auth()->user(), 'api')
        ->tool(UpdateEntityTool::class, [
            'campaign_id' => 1,
            'entity_id' => $entity->id,
            'name' => 'Admiral Vane',
            'type' => 'Naval Officer',
            'entry' => 'Promoted after the Battle of Silverkeep.',
            'entry_mode' => 'append',
            'is_private' => true,
            'title' => 'High Admiral',
            'age' => '36',
            'pronouns' => 'he/they',
        ])
        ->assertHasNoErrors()
        ->assertStructuredContent(fn ($json) => $json
            ->where('id', $entity->id)
            ->where('name', 'Admiral Vane')
            ->where('type', 'Naval Officer')
            ->where('is_private', true)
            ->where('character.title', 'High Admiral')
            ->where('character.age', '36')
            ->where('character.sex', 'Male')
            ->where('character.pronouns', 'he/they')
            ->etc());

    $entity->refresh();
    $character->refresh();

    expect($entity->name)->toBe('Admiral Vane')
        ->and($entity->type)->toBe('Naval Officer')
        ->and($entity->is_private)->toBeTruthy()
        ->and($entity->entry)->toContain('Original bio.')
        ->and($entity->entry)->toContain('Promoted after the Battle of Silverkeep.')
        ->and($character->title)->toBe('High Admiral')
        ->and($character->age)->toBe('36')
        ->and($character->pronouns)->toBe('he/they');

    KankaServer::actingAs(auth()->user(), 'api')
        ->tool(UpdateEntityTool::class, [
            'campaign_id' => 1,
            'entity_id' => $entity->id,
            'entry' => 'Fresh summary.',
            'entry_mode' => 'replace',
        ])
        ->assertHasNoErrors();

    expect($entity->fresh()->entry)->toContain('Fresh summary.')
        ->and($entity->fresh()->entry)->not->toContain('Original bio.');
});

it('rejects character fields on non-character entities and empty update payloads', function () {
    $this->asUser()->withCampaign();
    $location = Location::factory()->create(['campaign_id' => 1, 'name' => 'Silverkeep']);
    $entity = $location->entity;

    KankaServer::actingAs(auth()->user(), 'api')
        ->tool(UpdateEntityTool::class, [
            'campaign_id' => 1,
            'entity_id' => $entity->id,
            'title' => 'Not A Character',
        ])
        ->assertHasErrors();

    KankaServer::actingAs(auth()->user(), 'api')
        ->tool(UpdateEntityTool::class, [
            'campaign_id' => 1,
            'entity_id' => $entity->id,
        ])
        ->assertHasErrors();
});

it('soft-deletes an entity when authorized and blocks unauthorized members', function () {
    $this->asUser()->withCampaign();
    $admin = auth()->user();
    $character = Character::factory()->create(['campaign_id' => 1, 'name' => 'Temporary NPC']);
    $entity = $character->entity;

    $member = User::factory()->create(['pledge' => Pledge::WYVERN]);
    CampaignUser::create(['campaign_id' => 1, 'user_id' => $member->id]);

    CampaignLocalization::clearCampaign();
    app()->forgetInstance(EntityPermissionService::class);
    app(EntityPermissionService::class);

    KankaServer::actingAs($member, 'api')
        ->tool(UpdateEntityTool::class, [
            'campaign_id' => 1,
            'entity_id' => $entity->id,
            'name' => 'Unauthorized Rename',
        ])
        ->assertHasErrors();

    KankaServer::actingAs($member, 'api')
        ->tool(DeleteEntityTool::class, [
            'campaign_id' => 1,
            'entity_id' => $entity->id,
        ])
        ->assertHasErrors();

    expect($entity->fresh()->deleted_at)->toBeNull();

    CampaignLocalization::clearCampaign();
    app()->forgetInstance(EntityPermissionService::class);
    app(EntityPermissionService::class);

    KankaServer::actingAs($admin, 'api')
        ->tool(DeleteEntityTool::class, [
            'campaign_id' => 1,
            'entity_id' => $entity->id,
        ])
        ->assertHasNoErrors()
        ->assertStructuredContent(fn ($json) => $json
            ->where('deleted', true)
            ->where('id', $entity->id)
            ->where('name', 'Temporary NPC')
            ->etc());

    expect($entity->fresh()->deleted_at)->not->toBeNull();
});

it('updates and soft-deletes entity posts with replace and append modes', function () {
    $this->asUser()->withCampaign();
    $character = Character::factory()->create(['campaign_id' => 1, 'name' => 'Session Log']);
    $entity = $character->entity;
    $post = Post::factory()->create([
        'entity_id' => $entity->id,
        'name' => 'Session 1',
        'entry' => '<p>First paragraph.</p>',
        'visibility_id' => Visibility::Admin,
    ]);

    KankaServer::actingAs(auth()->user(), 'api')
        ->tool(UpdateEntityPostTool::class, [
            'campaign_id' => 1,
            'entity_id' => $entity->id,
            'post_id' => $post->id,
            'name' => 'Session 1 (Revised)',
            'entry' => 'Second paragraph.',
            'entry_mode' => 'append',
            'visibility' => 'all',
            'position' => 3,
        ])
        ->assertHasNoErrors()
        ->assertStructuredContent(fn ($json) => $json
            ->where('id', $post->id)
            ->where('entity_id', $entity->id)
            ->where('name', 'Session 1 (Revised)')
            ->where('visibility', Visibility::All->value)
            ->where('position', 3)
            ->etc());

    $post->refresh();
    expect($post->name)->toBe('Session 1 (Revised)')
        ->and($post->entry)->toContain('First paragraph.')
        ->and($post->entry)->toContain('Second paragraph.')
        ->and($post->visibility_id)->toBe(Visibility::All);

    KankaServer::actingAs(auth()->user(), 'api')
        ->tool(DeleteEntityPostTool::class, [
            'campaign_id' => 1,
            'entity_id' => $entity->id,
            'post_id' => $post->id,
        ])
        ->assertHasNoErrors()
        ->assertStructuredContent(fn ($json) => $json
            ->where('deleted', true)
            ->where('id', $post->id)
            ->where('entity_id', $entity->id)
            ->etc());

    expect($post->fresh()->deleted_at)->not->toBeNull();
});

it('enforces entity scoping and permissions on post update and delete', function () {
    $this->asUser()->withCampaign();
    $admin = auth()->user();

    $c1 = Character::factory()->create(['campaign_id' => 1, 'name' => 'Hero One']);
    $c2 = Character::factory()->create(['campaign_id' => 1, 'name' => 'Hero Two']);
    $post = Post::factory()->create([
        'entity_id' => $c1->entity->id,
        'name' => 'Secret Note',
        'entry' => 'Hidden details.',
        'visibility_id' => Visibility::Admin,
    ]);

    // Wrong entity_id must fail
    KankaServer::actingAs($admin, 'api')
        ->tool(UpdateEntityPostTool::class, [
            'campaign_id' => 1,
            'entity_id' => $c2->entity->id,
            'post_id' => $post->id,
            'name' => 'Cross-Entity Edit',
        ])
        ->assertHasErrors();

    KankaServer::actingAs($admin, 'api')
        ->tool(DeleteEntityPostTool::class, [
            'campaign_id' => 1,
            'entity_id' => $c2->entity->id,
            'post_id' => $post->id,
        ])
        ->assertHasErrors();

    // Non-admin member without permissions must fail
    $member = User::factory()->create(['pledge' => Pledge::WYVERN]);
    CampaignUser::create(['campaign_id' => 1, 'user_id' => $member->id]);

    CampaignLocalization::clearCampaign();
    app()->forgetInstance(EntityPermissionService::class);
    app(EntityPermissionService::class);

    KankaServer::actingAs($member, 'api')
        ->tool(UpdateEntityPostTool::class, [
            'campaign_id' => 1,
            'entity_id' => $c1->entity->id,
            'post_id' => $post->id,
            'name' => 'Member Edit',
        ])
        ->assertHasErrors();

    KankaServer::actingAs($member, 'api')
        ->tool(DeleteEntityPostTool::class, [
            'campaign_id' => 1,
            'entity_id' => $c1->entity->id,
            'post_id' => $post->id,
        ])
        ->assertHasErrors();

    expect($post->fresh()->name)->toBe('Secret Note')
        ->and($post->fresh()->deleted_at)->toBeNull();
});

it('creates, updates, and deletes entity attributes including checkbox and section types', function () {
    $this->asUser()->withCampaign();
    $character = Character::factory()->create(['campaign_id' => 1, 'name' => 'Elara']);
    $entity = $character->entity;

    $createResponse = KankaServer::actingAs(auth()->user(), 'api')
        ->tool(CreateEntityAttributeTool::class, [
            'campaign_id' => 1,
            'entity_id' => $entity->id,
            'name' => 'Class',
            'value' => 'Wizard',
            'type' => 'standard',
            'is_pinned' => true,
        ])
        ->assertHasNoErrors()
        ->assertStructuredContent(fn ($json) => $json
            ->where('entity_id', $entity->id)
            ->where('name', 'Class')
            ->where('type', 'standard')
            ->where('type_id', AttributeType::Standard->value)
            ->where('value', 'Wizard')
            ->where('is_private', false)
            ->where('is_pinned', true)
            ->where('is_hidden', false)
            ->etc());

    $attribute = $entity->attributes()->where('name', 'Class')->firstOrFail();

    KankaServer::actingAs(auth()->user(), 'api')
        ->tool(UpdateEntityAttributeTool::class, [
            'campaign_id' => 1,
            'entity_id' => $entity->id,
            'attribute_id' => $attribute->id,
            'name' => 'Subclass',
            'value' => 'Evocation',
            'is_private' => true,
            'is_hidden' => true,
            'default_order' => 5,
        ])
        ->assertHasNoErrors()
        ->assertStructuredContent(fn ($json) => $json
            ->where('id', $attribute->id)
            ->where('name', 'Subclass')
            ->where('value', 'Evocation')
            ->where('is_private', true)
            ->where('is_hidden', true)
            ->where('default_order', 5)
            ->etc());

    // Checkbox attribute normalization
    KankaServer::actingAs(auth()->user(), 'api')
        ->tool(CreateEntityAttributeTool::class, [
            'campaign_id' => 1,
            'entity_id' => $entity->id,
            'name' => 'Inspired',
            'type' => 'checkbox',
            'value' => 'true',
        ])
        ->assertHasNoErrors()
        ->assertStructuredContent(fn ($json) => $json
            ->where('type', 'checkbox')
            ->where('value', true)
            ->etc());

    KankaServer::actingAs(auth()->user(), 'api')
        ->tool(DeleteEntityAttributeTool::class, [
            'campaign_id' => 1,
            'entity_id' => $entity->id,
            'attribute_id' => $attribute->id,
        ])
        ->assertHasNoErrors()
        ->assertStructuredContent(fn ($json) => $json
            ->where('deleted', true)
            ->where('id', $attribute->id)
            ->where('name', 'Subclass')
            ->etc());

    expect(Attribute::find($attribute->id))->toBeNull();
});

it('enforces entity scoping and permissions on attribute mutations', function () {
    $this->asUser()->withCampaign();
    $admin = auth()->user();

    $c1 = Character::factory()->create(['campaign_id' => 1, 'name' => 'Hero One']);
    $c2 = Character::factory()->create(['campaign_id' => 1, 'name' => 'Hero Two']);
    $attribute = Attribute::factory()->create([
        'entity_id' => $c1->entity->id,
        'name' => 'Secret Stat',
        'value' => '99',
        'is_private' => true,
    ]);

    // Wrong entity_id must fail
    KankaServer::actingAs($admin, 'api')
        ->tool(UpdateEntityAttributeTool::class, [
            'campaign_id' => 1,
            'entity_id' => $c2->entity->id,
            'attribute_id' => $attribute->id,
            'value' => '100',
        ])
        ->assertHasErrors();

    KankaServer::actingAs($admin, 'api')
        ->tool(DeleteEntityAttributeTool::class, [
            'campaign_id' => 1,
            'entity_id' => $c2->entity->id,
            'attribute_id' => $attribute->id,
        ])
        ->assertHasErrors();

    // Non-admin member without update permission must fail
    $member = User::factory()->create(['pledge' => Pledge::WYVERN]);
    CampaignUser::create(['campaign_id' => 1, 'user_id' => $member->id]);

    CampaignLocalization::clearCampaign();
    app()->forgetInstance(EntityPermissionService::class);
    app(EntityPermissionService::class);

    KankaServer::actingAs($member, 'api')
        ->tool(CreateEntityAttributeTool::class, [
            'campaign_id' => 1,
            'entity_id' => $c1->entity->id,
            'name' => 'Injected',
            'value' => 'Bad',
        ])
        ->assertHasErrors();

    KankaServer::actingAs($member, 'api')
        ->tool(UpdateEntityAttributeTool::class, [
            'campaign_id' => 1,
            'entity_id' => $c1->entity->id,
            'attribute_id' => $attribute->id,
            'value' => '0',
        ])
        ->assertHasErrors();

    KankaServer::actingAs($member, 'api')
        ->tool(DeleteEntityAttributeTool::class, [
            'campaign_id' => 1,
            'entity_id' => $c1->entity->id,
            'attribute_id' => $attribute->id,
        ])
        ->assertHasErrors();

    expect($attribute->fresh()->value)->toBe('99');
});
