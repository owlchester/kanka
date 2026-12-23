<?php

use App\Facades\UserCache;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;

it('scopes user cache queries when populated inside Relation::noConstraints', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $campaignA = Campaign::factory()->create();
    $campaignB = Campaign::factory()->create();

    $userA->campaigns()->attach($campaignA->id);
    $userB->campaigns()->attach($campaignB->id);

    UserCache::user($userA)->clear();

    $campaigns = null;
    $constraintsStillDisabled = null;

    Relation::noConstraints(function () use ($userA, &$campaigns, &$constraintsStillDisabled): void {
        $campaigns = UserCache::user($userA)->campaigns();

        $probe = $userA->campaigns()->toSql();
        $constraintsStillDisabled = ! str_contains($probe, 'campaign_user.user_id');
    });

    expect($campaigns)->toHaveCount(1)
        ->and(collect($campaigns)->pluck('id')->all())->toBe([$campaignA->id])
        ->and($constraintsStillDisabled)->toBeTrue();
});
