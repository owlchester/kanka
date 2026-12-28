<?php

use App\Enums\UiFont;
use App\Models\Campaign;

it('resolves ui fonts from override and boosted campaign settings', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::first();

    $campaign->ui_settings = ['font' => 'fantasy'];
    $campaign->save();

    // Non-boosted campaigns stay on default font
    expect(UiFont::resolve(campaign: $campaign))->toBe(UiFont::Default);

    // Boosted campaigns apply their configured font
    $campaign->boost_count = 1;
    $campaign->save();
    expect(UiFont::resolve(campaign: $campaign))->toBe(UiFont::Fantasy);
    expect($campaign->uiFont())->toBe(UiFont::Fantasy);

    // Query overrides work and unknown values fall back safely
    expect(UiFont::resolve(campaign: $campaign, override: 'scifi'))->toBe(UiFont::Scifi);
    expect(UiFont::resolve(campaign: $campaign, override: 'default'))->toBe(UiFont::Default);
    expect(UiFont::resolve(campaign: $campaign, override: 'unknown'))->toBe(UiFont::Fantasy);
});

it('has a css entry file for every non-default font preset', function () {
    expect(UiFont::Default->cssPath())->toBeNull();

    foreach (UiFont::cases() as $font) {
        if ($font === UiFont::Default) {
            continue;
        }

        $path = $font->cssPath();
        expect($path)->toBe("resources/css/fonts/{$font->value}.css");
        expect(file_exists(base_path($path)))->toBeTrue();
    }
});

it('updates and clears the campaign font via the theme override endpoint', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::first();
    $campaign->boost_count = 1;
    $campaign->save();

    $this->post(route('campaign-theme.save', $campaign), [
        'font' => 'chronicle',
    ])->assertRedirect(route('campaign_styles.index', $campaign));

    expect($campaign->fresh()->ui_settings['font'] ?? null)->toBe('chronicle');

    $this->post(route('campaign-theme.save', $campaign), [
        'font' => '',
    ])->assertRedirect(route('campaign_styles.index', $campaign));

    expect($campaign->fresh()->ui_settings)->not->toHaveKey('font');
});

it('rejects invalid campaign font values', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::first();
    $campaign->boost_count = 1;
    $campaign->save();

    $this->post(route('campaign-theme.save', $campaign), [
        'font' => 'comic-sans',
    ])->assertSessionHasErrors('font');
});

it('renders data-font on boosted campaign pages only', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::first();
    $campaign->ui_settings = ['font' => 'typewriter'];
    $campaign->save();

    $this->get(route('campaign_styles.index', $campaign))
        ->assertSuccessful()
        ->assertSee('data-font="default"', false);

    $campaign->boost_count = 1;
    $campaign->save();

    $this->get(route('campaign_styles.index', $campaign))
        ->assertSuccessful()
        ->assertSee('data-font="typewriter"', false);
});
