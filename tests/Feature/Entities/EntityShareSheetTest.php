<?php

use App\Enums\CampaignVisibility;
use App\Enums\Permission;
use App\Facades\Identity;
use App\Http\Middleware\ReplicationSwitcher;
use App\Models\Campaign;
use App\Models\CampaignPermission;
use App\Models\CampaignRole;
use App\Models\CampaignRoleUser;
use App\Models\Character;
use App\Models\User;
use App\Services\Submenus\SubmenuService;

it('omits permissions from the entity submenu', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $campaign = Campaign::findOrFail(1);
    $entity = Character::findOrFail(1)->entity;
    $user = User::findOrFail(1);

    $items = app(SubmenuService::class)
        ->campaign($campaign)
        ->user($user)
        ->entity($entity)
        ->items();

    $keys = collect($items)->flatMap(fn ($section) => array_keys($section))->all();

    expect($keys)->not->toContain('permissions');
});

it('loads the unified share sheet for admins with only overridden members marked', function () {
    $this->asUser()->withCampaign()->withCharacters()->withMember();

    $campaign = Campaign::findOrFail(1);
    $entity = Character::findOrFail(1)->entity;
    $member = User::findOrFail(2);
    $otherMember = User::factory()->create();
    $campaign->users()->attach($otherMember->id);

    CampaignPermission::create([
        'campaign_id' => $campaign->id,
        'user_id' => $member->id,
        'entity_type_id' => $entity->type_id,
        'entity_id' => $entity->id,
        'action' => Permission::View->value,
        'access' => true,
    ]);

    $response = $this->get(route('entities.permissions', [$campaign, $entity]))
        ->assertOk()
        ->assertViewHas('canTogglePrivacy', true)
        ->assertViewHas('canEditPermissions', true);

    $catalog = collect($response->viewData('membersCatalog'));
    expect($catalog->firstWhere('id', $member->id)['has_override'])->toBeTrue()
        ->and($catalog->firstWhere('id', $otherMember->id)['has_override'])->toBeFalse();
});

it('allows a non-admin with entity permissions to open and save the share sheet without privacy toggle', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $campaign = Campaign::findOrFail(1);
    $entity = Character::findOrFail(1)->entity;

    CampaignPermission::create([
        'campaign_id' => $campaign->id,
        'campaign_role_id' => 3,
        'entity_type_id' => $entity->type_id,
        'action' => Permission::Update->value,
        'access' => true,
    ]);
    CampaignPermission::create([
        'campaign_id' => $campaign->id,
        'campaign_role_id' => 3,
        'entity_type_id' => $entity->type_id,
        'entity_id' => $entity->id,
        'action' => Permission::Permissions->value,
        'access' => true,
    ]);

    $this->asPlayer();

    $this->get(route('entities.permissions', [$campaign, $entity]))
        ->assertOk()
        ->assertViewHas('canTogglePrivacy', false)
        ->assertViewHas('canEditPermissions', true);

    $this->post(route('entities.permissions-process', [$campaign, $entity]), [
        'entity_id' => $entity->id,
        'role' => [
            3 => [
                Permission::View->value => 'allow',
                Permission::Update->value => 'inherit',
                Permission::Delete->value => 'inherit',
                Permission::Posts->value => 'inherit',
            ],
        ],
    ])->assertRedirect();

    expect(CampaignPermission::where('entity_id', $entity->id)
        ->where('campaign_role_id', 3)
        ->where('action', Permission::View->value)
        ->where('access', true)
        ->exists())->toBeTrue();
});

it('persists member overrides and deletes removed member overrides on save', function () {
    $this->asUser()->withCampaign()->withCharacters()->withMember();

    $campaign = Campaign::findOrFail(1);
    $entity = Character::findOrFail(1)->entity;
    $member = User::findOrFail(2);

    $this->post(route('entities.permissions-process', [$campaign, $entity]), [
        'entity_id' => $entity->id,
        'user' => [
            $member->id => [
                Permission::View->value => 'allow',
                Permission::Update->value => 'inherit',
                Permission::Delete->value => 'inherit',
                Permission::Posts->value => 'inherit',
            ],
        ],
    ])->assertRedirect();

    expect(CampaignPermission::where('entity_id', $entity->id)
        ->where('user_id', $member->id)
        ->where('action', Permission::View->value)
        ->where('access', true)
        ->exists())->toBeTrue();

    // Simulate a fresh request so the cached Route controller & PermissionService are reset
    app('router')->getRoutes()->getByName('entities.permissions-process')->flushController();

    // Removing member from submitted payload deletes their override
    $this->post(route('entities.permissions-process', [$campaign, $entity]), [
        'entity_id' => $entity->id,
    ])->assertRedirect()->assertSessionHas('success_raw');

    expect(CampaignPermission::where('entity_id', $entity->id)
        ->where('user_id', $member->id)
        ->exists())->toBeFalse();
});

it('forbids unauthorized players from accessing the share sheet', function () {
    $this->asUser()->withCampaign()->withCharacters()->asPlayer();

    $campaign = Campaign::findOrFail(1);
    $entity = Character::findOrFail(1)->entity;

    $this->get(route('entities.permissions', [$campaign, $entity]))
        ->assertForbidden();
});

it('forbids guests from accessing the share sheet on public campaigns', function () {
    $this->withoutMiddleware(ReplicationSwitcher::class);
    $this->asUser()->withCampaign(['visibility_id' => CampaignVisibility::public])->withCharacters();

    $campaign = Campaign::findOrFail(1);
    $entity = Character::findOrFail(1)->entity;

    auth()->forgetGuards();
    $this->app['auth']->guard('web')->logout();

    $this->get(route('entities.permissions', [$campaign, $entity]))
        ->assertForbidden();

    $this->get(route('entities.quick-privacy', [$campaign, $entity]))
        ->assertForbidden();
});

it('includes alphabetically sorted switchable member_ids on non-public roles for admins', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $campaign = Campaign::findOrFail(1);
    $entity = Character::findOrFail(1)->entity;
    $adminRole = $campaign->roles()->admin()->firstOrFail();
    $publicRole = $campaign->publicRole;
    $playerRole = CampaignRole::create([
        'campaign_id' => $campaign->id,
        'name' => 'Players',
        'is_admin' => false,
        'is_public' => false,
    ]);

    $zara = User::factory()->create(['name' => 'Zara']);
    $alice = User::factory()->create(['name' => 'alice']);
    $bob = User::factory()->create(['name' => 'Bob']);
    $banned = User::factory()->create(['name' => 'Aaron', 'banned_until' => now()->addDay()]);
    $coAdmin = User::factory()->create(['name' => 'Admin Two']);

    foreach ([$zara, $alice, $bob, $banned, $coAdmin] as $member) {
        $campaign->users()->attach($member->id);
        CampaignRoleUser::create([
            'campaign_role_id' => $playerRole->id,
            'user_id' => $member->id,
        ]);
    }
    CampaignRoleUser::create([
        'campaign_role_id' => $adminRole->id,
        'user_id' => $coAdmin->id,
    ]);

    $response = $this->get(route('entities.permissions', [$campaign, $entity]))
        ->assertOk();

    $roles = collect($response->viewData('rolesData'));
    $playerRoleData = $roles->firstWhere('id', $playerRole->id);
    $publicRoleData = $roles->firstWhere('id', $publicRole->id);

    expect($playerRoleData['member_ids'])->toBe([$alice->id, $bob->id, $zara->id])
        ->and($publicRoleData['member_ids'])->toBe([]);
});

it('returns empty member_ids on all roles for non-admin users with entity permissions', function () {
    $this->asUser()->withCampaign()->withCharacters()->withMember();

    $campaign = Campaign::findOrFail(1);
    $entity = Character::findOrFail(1)->entity;
    $member = User::findOrFail(2);
    $playerRole = CampaignRole::findOrFail(3);

    CampaignRoleUser::create([
        'campaign_role_id' => $playerRole->id,
        'user_id' => $member->id,
    ]);
    CampaignPermission::create([
        'campaign_id' => $campaign->id,
        'campaign_role_id' => $playerRole->id,
        'entity_type_id' => $entity->type_id,
        'action' => Permission::Update->value,
        'access' => true,
    ]);
    CampaignPermission::create([
        'campaign_id' => $campaign->id,
        'campaign_role_id' => $playerRole->id,
        'entity_type_id' => $entity->type_id,
        'entity_id' => $entity->id,
        'action' => Permission::Permissions->value,
        'access' => true,
    ]);

    $this->asPlayer();

    $response = $this->get(route('entities.permissions', [$campaign, $entity]))
        ->assertOk();

    $roles = collect($response->viewData('rolesData'));
    expect($roles->pluck('member_ids')->every(fn ($ids) => $ids === []))->toBeTrue();
});

it('returns empty member_ids on all roles when an admin is currently impersonating', function () {
    $this->asUser()->withCampaign()->withCharacters()->withMember();

    $campaign = Campaign::findOrFail(1);
    $entity = Character::findOrFail(1)->entity;
    $owner = User::findOrFail(1);
    $member = User::findOrFail(2);
    $playerRole = CampaignRole::findOrFail(3);

    CampaignRoleUser::create([
        'campaign_role_id' => $playerRole->id,
        'user_id' => $member->id,
    ]);

    // Grant the impersonated user permission to open the share sheet
    CampaignPermission::create([
        'campaign_id' => $campaign->id,
        'campaign_role_id' => $playerRole->id,
        'entity_type_id' => $entity->type_id,
        'action' => Permission::Update->value,
        'access' => true,
    ]);
    CampaignPermission::create([
        'campaign_id' => $campaign->id,
        'campaign_role_id' => $playerRole->id,
        'entity_type_id' => $entity->type_id,
        'entity_id' => $entity->id,
        'action' => Permission::Permissions->value,
        'access' => true,
    ]);

    $this->actingAs($member)
        ->withSession([
            Identity::getSessionKey() => $owner->id,
            Identity::getSessionCampaignKey() => $campaign->id,
        ]);

    $response = $this->get(route('entities.permissions', [$campaign, $entity]))
        ->assertOk();

    $roles = collect($response->viewData('rolesData'));
    expect($roles->pluck('member_ids')->every(fn ($ids) => $ids === []))->toBeTrue();
});
