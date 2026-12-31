<?php

use App\Models\Post;
use App\Services\StarterService;
use Database\Seeders\EntityTypesTableSeeder;
use Database\Seeders\VisibilitiesTableSeeder;
use Illuminate\Routing\Route;

it('creates the starter campaign with ordered posts and a complete dashboard', function () {
    $this->asUser();
    $this->seed([VisibilitiesTableSeeder::class, EntityTypesTableSeeder::class]);
    $route = (new Route('GET', '/', fn () => null))->bind(request());
    request()->setRouteResolver(fn () => $route);

    $campaign = app(StarterService::class)->user(auth()->user())->create();

    $positions = Post::query()->pluck('position', 'name');
    expect($positions)->toHaveCount(5)
        ->and($positions[__('starter.kingdom.recent.title')])->toBe(1)
        ->and($positions[__('starter.city.districts.title')])->toBe(1)
        ->and($positions[__('starter.city.locations.title')])->toBe(2)
        ->and($positions[__('starter.character1.background.title')])->toBe(1)
        ->and($positions[__('starter.character2.skills.title')])->toBe(1);

    $widgets = $campaign->widgets()->orderBy('position')->get();
    expect($widgets->mapWithKeys(fn ($widget) => [$widget->widget->value => $widget->colSize()])->all())
        ->toBe(['onboarding' => 12, 'recent' => 6, 'help' => 6]);
});
