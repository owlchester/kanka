<?php

use App\Models\User;
use App\ValueObjects\UserSettings;
use Illuminate\Support\Facades\DB;

it('casts users.settings to a typed UserSettings value object and ignores unknown keys', function (): void {
    $user = User::factory()->create([
        'settings' => [
            'editor' => 'tiptap',
            'entry_form_layout' => 'modern',
            'date_format' => 'd.m.Y',
            'advanced_mentions' => 1,
            'mail_release' => 1,
            'grandfathered_boost' => 1,
            'banner_kanka_v2' => true,
            'releases_1' => 147,
            'characters_layout' => 'table',
        ],
    ]);

    $fresh = $user->fresh();

    expect($fresh->settings)->toBeInstanceOf(UserSettings::class)
        ->and($fresh->settings->editor)->toBe('tiptap')
        ->and($fresh->settings->entryFormLayout)->toBe('modern')
        ->and($fresh->settings->dateFormat)->toBe('d.m.Y')
        ->and($fresh->settings->advancedMentions)->toBeTrue()
        ->and($fresh->settings->mailRelease)->toBeTrue()
        ->and($fresh->settings->grandfatheredBoost)->toBeTrue()
        ->and($fresh->settings->toArray())->toBe([
            'editor' => 'tiptap',
            'entry_form_layout' => 'modern',
            'advanced_mentions' => true,
            'date_format' => 'd.m.Y',
            'mail_release' => 1,
            'grandfathered_boost' => 1,
        ]);

    $fresh->settings->grandfatheredBoost = false;
    $fresh->settings->dateFormat = null;
    $fresh->save();

    $reloaded = $fresh->fresh();
    expect($reloaded->settings->grandfatheredBoost)->toBeFalse()
        ->and($reloaded->settings->dateFormat)->toBeNull()
        ->and($reloaded->settings->toArray())->not->toHaveKey('grandfathered_boost')
        ->and($reloaded->settings->toArray())->not->toHaveKey('date_format');
});

it('prunes legacy releases, banners, tutorials, and listing keys from users.settings', function (): void {
    $migration = require database_path('migrations/2026_12_27_140000_prune_legacy_user_settings_keys.php');

    $mixedUser = User::factory()->create();
    DB::table('users')->where('id', $mixedUser->id)->update([
        'settings' => json_encode([
            'releases_1' => 147,
            'releases_4' => 138,
            'releases_3' => 122,
            'releases_2' => 110,
            'releases_5' => 89,
            'banner_4yearpromo' => true,
            'banner_das_migration' => true,
            'banner_5yearpromo' => true,
            'tutorial_pagination' => true,
            'banner_kanka_v2' => true,
            'banner_bf2023' => true,
            'characters_layout' => 'table',
            'locations_nested' => false,
            'entity_explore' => 1,
            'date_format' => 'd.m.Y',
            'editor' => 'tiptap',
            'mail_release' => 1,
        ]),
    ]);

    $junkOnlyUser = User::factory()->create();
    DB::table('users')->where('id', $junkOnlyUser->id)->update([
        'settings' => json_encode([
            'releases_1' => 144,
            'banner_kanka_v2' => true,
            'characters_layout' => 'table',
        ]),
    ]);

    $migration->up();

    $rawMixed = json_decode((string) DB::table('users')->where('id', $mixedUser->id)->value('settings'), true);
    expect($rawMixed)->toBe([
        'date_format' => 'd.m.Y',
        'editor' => 'tiptap',
        'mail_release' => 1,
    ]);

    expect(DB::table('users')->where('id', $junkOnlyUser->id)->value('settings'))->toBeNull();
});
