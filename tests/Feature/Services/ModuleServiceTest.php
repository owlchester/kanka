<?php

use App\Enums\EntityTypeCode;
use App\Facades\Module;
use App\Models\Campaign;
use App\Models\EntityType;
use App\Services\Campaign\EntityTypeRegistry;
use Illuminate\Support\Facades\Cache;

it('resolves all standard entity type codes from the database registry including whiteboard', function () {
    $this->asUser()->withCampaign();

    $ids = EntityTypeCode::ids();
    expect($ids)->toHaveCount(count(EntityTypeCode::cases()));

    foreach (EntityTypeCode::cases() as $code) {
        $dbType = EntityType::default()->where('code', $code->value)->firstOrFail();

        expect($code->id())->toBe($dbType->id)
            ->and($code->entityType()->is($dbType))->toBeTrue()
            ->and(EntityTypeCode::tryFromId($dbType->id))->toBe($code)
            ->and(EntityTypeCode::isStandardId($dbType->id))->toBeTrue()
            ->and(class_exists($code->modelClass()))->toBeTrue()
            ->and(class_exists($code->storeRequestClass()))->toBeTrue();
    }
});

it('does not cache an empty entity_types table and flushes when a default type changes', function () {
    $registry = app(EntityTypeRegistry::class);
    $registry->flush();

    expect(Cache::has('entity_types.defaults.v1'))->toBeFalse();

    $this->asUser()->withCampaign();

    $abilityId = EntityTypeCode::Ability->id();
    expect($abilityId)->toBeGreaterThan(0)
        ->and(Cache::has('entity_types.defaults.v1'))->toBeTrue();

    $ability = EntityTypeCode::Ability->entityType();
    $ability->icon = 'fa-bolt';
    $ability->save();

    expect(Cache::has('entity_types.defaults.v1'))->toBeFalse()
        ->and($registry->iconForCode(EntityTypeCode::Ability))->toBe('fa-bolt');
});

it('resolves Module::for and module() helper across codes, strings, ids, and EntityType models', function () {
    $this->asUser()->withCampaign();

    $campaign = Campaign::findOrFail(1);
    $abilityId = EntityTypeCode::Ability->id();

    expect(Module::for(EntityTypeCode::Ability)->singular())->toBe(__('entities.ability'))
        ->and(Module::for(EntityTypeCode::Ability)->plural())->toBe(__('entities.abilities'))
        ->and(module('ability')->plural())->toBe(__('entities.abilities'))
        ->and(module('abilities')->singular())->toBe(__('entities.ability'))
        ->and(module($abilityId)->plural())->toBe(__('entities.abilities'))
        ->and(module(EntityTypeCode::Ability->entityType())->id())->toBe($abilityId)
        ->and(module('ability')->customSingular())->toBeNull()
        ->and(module('ability')->customPlural())->toBeNull()
        ->and(module('ability')->customIcon())->toBeNull();

    $campaign->settings = array_merge($campaign->settings ?? [], [
        'modules' => [
            $abilityId => [
                's' => 'Spell',
                'p' => 'Spells',
                'i' => 'fa-solid fa-wand-sparkles',
            ],
        ],
    ]);
    $campaign->save();

    expect(module('ability', $campaign)->singular())->toBe('Spell')
        ->and(module('ability', $campaign)->plural())->toBe('Spells')
        ->and(module('ability', $campaign)->icon())->toBe('fa-solid fa-wand-sparkles')
        ->and(module('ability', $campaign)->customSingular())->toBe('Spell')
        ->and(module('ability', $campaign)->customPlural())->toBe('Spells')
        ->and(module('ability', $campaign)->customIcon())->toBe('fa-solid fa-wand-sparkles');
});

it('resolves custom campaign EntityTypes via Module::for and module()', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    $custom = new EntityType([
        'code' => 'gadget',
        'is_special' => true,
        'is_enabled' => true,
        'position' => 99,
    ]);
    $custom->campaign_id = $campaign->id;
    $custom->singular = 'Gadget';
    $custom->plural = 'Gadgets';
    $custom->icon = 'fa-solid fa-gear';
    $custom->save();

    expect(EntityTypeCode::isStandardId($custom->id))->toBeFalse()
        ->and(module($custom, $campaign)->id())->toBe($custom->id)
        ->and(module($custom, $campaign)->code())->toBeNull()
        ->and(module($custom, $campaign)->singular())->toBe('Gadget')
        ->and(module($custom, $campaign)->plural())->toBe('Gadgets')
        ->and(module($custom, $campaign)->icon())->toBe('fa-solid fa-gear')
        ->and(module($custom->id, $campaign)->singular())->toBe('Gadget')
        ->and(module($custom->id, $campaign)->plural())->toBe('Gadgets');
});
