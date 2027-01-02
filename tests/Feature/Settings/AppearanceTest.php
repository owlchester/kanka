<?php

use App\Enums\UiTheme;
use App\Facades\UserCache;
use App\Models\Campaign;

it('renders radio selectors instead of dropdowns on the appearance page', function () {
    $this->asUser();

    $response = $this->get(route('settings.appearance'));

    $response->assertSuccessful()
        ->assertDontSee('<select', false)
        ->assertSee('data-appearance-settings', false)
        ->assertSee('data-saving-label="Saving..."', false)
        ->assertSee('data-saved-label="Saved"', false)
        ->assertSee('data-error-message="Unable to save setting. Please try again."', false)
        ->assertSee('data-reload-message="Reload the page for this to take effect."', false)
        ->assertDontSee('settings/appearance.status.', false)
        ->assertSee('name="theme"', false)
        ->assertSee('value="parchment"', false)
        ->assertSee('value="slate"', false)
        ->assertSee('value="forest"', false)
        ->assertSee('name="entry_form_layout"', false)
        ->assertSee('name="editor"', false)
        ->assertSee('name="date_format"', false)
        ->assertSee('name="campaign_switcher_order_by"', false)
        ->assertSee('name="advanced_mentions"', false);
});

it('auto-saves individual appearance settings via json without clobbering others', function (string $field, mixed $value, callable $assertStored, string $expectedTheme = 'light') {
    $this->asUser();
    $user = auth()->user();
    $user->theme = 'dark';
    $user->saveSettings([
        'editor' => 'tiptap',
        'date_format' => 'Y-m-d',
        'entry_form_layout' => 'modern',
        'campaign_switcher_order_by' => 'alphabetical',
        'advanced_mentions' => '1',
    ])->save();

    $response = $this->patchJson(route('settings.appearance.update'), [$field => $value]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => __('settings/appearance.success'),
            'theme' => $expectedTheme,
        ]);

    $fresh = $user->fresh();
    $assertStored($fresh);

    if ($field !== 'theme') {
        expect($fresh->theme)->toBe('dark');
    }
    if ($field !== 'editor') {
        expect($fresh->editor)->toBe('tiptap');
    }
    if ($field !== 'date_format') {
        expect($fresh->date_format)->toBe('Y-m-d');
    }
    if ($field !== 'entry_form_layout') {
        expect($fresh->entry_form_layout)->toBe('modern');
    }
    if ($field !== 'campaign_switcher_order_by') {
        expect($fresh->campaignSwitcherOrderBy)->toBe('alphabetical');
    }
    if ($field !== 'advanced_mentions') {
        expect($fresh->alwaysAdvancedMentions())->toBeTrue();
    }
})->with([
    'theme parchment' => ['theme', 'parchment', fn ($user) => expect($user->theme)->toBe('parchment'), 'parchment'],
    'theme slate' => ['theme', 'slate', fn ($user) => expect($user->theme)->toBe('slate'), 'slate'],
    'theme forest' => ['theme', 'forest', fn ($user) => expect($user->theme)->toBe('forest'), 'forest'],
    'theme midnight' => ['theme', 'midnight', fn ($user) => expect($user->theme)->toBe('midnight'), 'midnight'],
    'date format' => ['date_format', 'd.m.Y', fn ($user) => expect($user->date_format)->toBe('d.m.Y'), 'dark'],
    'campaign order' => ['campaign_switcher_order_by', 'r_alphabetical', fn ($user) => expect($user->campaignSwitcherOrderBy)->toBe('r_alphabetical'), 'dark'],
    'entry form layout' => ['entry_form_layout', 'legacy', fn ($user) => expect($user->entry_form_layout)->toBe('legacy'), 'dark'],
    'editor legacy' => ['editor', 'legacy', fn ($user) => expect($user->editor)->toBe('legacy'), 'dark'],
    'advanced mentions off' => ['advanced_mentions', '0', fn ($user) => expect($user->alwaysAdvancedMentions())->toBeFalse(), 'dark'],
]);

it('resets appearance settings back to defaults when empty values are sent', function (string $field, mixed $value, callable $assertReset) {
    $this->asUser();
    $user = auth()->user();
    $user->theme = 'midnight';
    $user->saveSettings([
        'editor' => 'tiptap',
        'date_format' => 'Y-m-d',
        'campaign_switcher_order_by' => 'alphabetical',
        'advanced_mentions' => '1',
    ])->save();

    $this->patchJson(route('settings.appearance.update'), [$field => $value])
        ->assertOk()
        ->assertJson(['success' => true]);

    $assertReset($user->fresh());
})->with([
    'theme default' => ['theme', '', fn ($user) => expect($user->theme)->toBeNull()],
    'date format default' => ['date_format', null, fn ($user) => expect($user->date_format)->toBeNull()],
    'campaign order default' => ['campaign_switcher_order_by', null, fn ($user) => expect($user->campaignSwitcherOrderBy)->toBeNull()],
    'editor default' => ['editor', '', fn ($user) => expect($user->editor)->toBeNull()],
    'advanced mentions default' => ['advanced_mentions', '0', fn ($user) => expect($user->alwaysAdvancedMentions())->toBeFalse()],
]);

it('rejects invalid appearance setting values', function (string $field, mixed $value) {
    $this->asUser();

    $this->patchJson(route('settings.appearance.update'), [$field => $value])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'invalid theme' => ['theme', 'neon'],
    'invalid date format' => ['date_format', 'invalid-format'],
    'invalid campaign order' => ['campaign_switcher_order_by', 'random'],
    'invalid entry form layout' => ['entry_form_layout', 'unknown'],
    'invalid editor' => ['editor', 'quill'],
    'invalid advanced mentions' => ['advanced_mentions', 'maybe'],
]);

it('clears the user cache when campaign switcher order changes', function () {
    $this->asUser();

    UserCache::shouldReceive('clear')->once();

    $this->patchJson(route('settings.appearance.update'), [
        'campaign_switcher_order_by' => 'alphabetical',
    ])->assertOk();
});

it('resolves ui themes and color schemes from override, boosted campaign, and user preferences', function () {
    $this->asUser()->withCampaign();
    $user = auth()->user();
    $campaign = Campaign::first();

    $user->theme = 'slate';
    expect(UiTheme::resolve(campaign: $campaign, user: $user))->toBe(UiTheme::Slate);
    expect(UiTheme::resolve(campaign: $campaign, user: $user)->colorScheme())->toBe('dark');

    $campaign->boost_count = 1;
    $campaign->ui_settings = ['theme' => 'parchment'];
    $campaign->save();

    expect(UiTheme::resolve(campaign: $campaign, user: $user))->toBe(UiTheme::Parchment);
    expect(UiTheme::resolve(campaign: $campaign, user: $user)->colorScheme())->toBe('light');

    expect(UiTheme::resolve(campaign: $campaign, user: $user, override: 'forest'))->toBe(UiTheme::Forest);
    expect(UiTheme::resolve(campaign: $campaign, user: $user, override: 'base'))->toBe(UiTheme::Light);
});
