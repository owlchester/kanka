<?php

use App\Models\User;
use App\Models\UserAttribution;
use App\Services\Users\RegistrationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

it('backfills user_attributions from users.settings including legacy string tracking', function (): void {
    $migration = require database_path('migrations/2026_12_27_120000_create_user_attributions_table.php');

    // Roll back the table so we can simulate pre-migration rows in users.settings.
    $migration->down();

    $legacyGclidUser = User::factory()->create();
    DB::table('users')->where('id', $legacyGclidUser->id)->update([
        'settings' => json_encode([
            'tracking' => 'Cj0KCQiA8vSOBhCkARIsAGdp6RRgszjbpcJoTM2gwcHhNVUxntKquan4JnSeJaXFwOXJqDcduMfuhEoaAnyfEALw_wcB',
            'releases_1' => 144,
            'releases_4' => 138,
            'date_format' => 'd.m.Y',
        ]),
    ]);

    $structuredUser = User::factory()->create();
    DB::table('users')->where('id', $structuredUser->id)->update([
        'settings' => json_encode([
            'tracking' => [
                'source' => 'google',
                'medium' => 'cpc',
                'campaign' => 'worldbuilding',
                'id' => 'camp-42',
            ],
            'invited' => true,
            'editor' => 'tiptap',
        ]),
    ]);

    $invitedOnlyUser = User::factory()->create();
    DB::table('users')->where('id', $invitedOnlyUser->id)->update([
        'settings' => json_encode([
            'invited' => true,
        ]),
    ]);

    $plainUser = User::factory()->create();
    DB::table('users')->where('id', $plainUser->id)->update([
        'settings' => json_encode([
            'date_format' => 'Y-m-d',
        ]),
    ]);

    $migration->up();

    $legacyAttribution = UserAttribution::where('user_id', $legacyGclidUser->id)->first();
    expect($legacyAttribution)->not->toBeNull()
        ->and($legacyAttribution->source)->toBe('cpc')
        ->and($legacyAttribution->medium)->toBeNull()
        ->and($legacyAttribution->campaign)->toBeNull()
        ->and($legacyAttribution->utm_id)->toBeNull()
        ->and($legacyAttribution->invited)->toBeFalse()
        ->and($legacyGclidUser->fresh()->settings)->toBe([
            'releases_1' => 144,
            'releases_4' => 138,
            'date_format' => 'd.m.Y',
        ]);

    $structuredAttribution = UserAttribution::where('user_id', $structuredUser->id)->first();
    expect($structuredAttribution)->not->toBeNull()
        ->and($structuredAttribution->source)->toBe('google')
        ->and($structuredAttribution->medium)->toBe('cpc')
        ->and($structuredAttribution->campaign)->toBe('worldbuilding')
        ->and($structuredAttribution->utm_id)->toBe('camp-42')
        ->and($structuredAttribution->invited)->toBeTrue()
        ->and($structuredAttribution->summary())->toBe('google cpc worldbuilding camp-42')
        ->and($structuredUser->fresh()->settings)->toBe(['editor' => 'tiptap']);

    $invitedAttribution = UserAttribution::where('user_id', $invitedOnlyUser->id)->first();
    expect($invitedAttribution)->not->toBeNull()
        ->and($invitedAttribution->hasTracking())->toBeFalse()
        ->and($invitedAttribution->invited)->toBeTrue()
        ->and($invitedOnlyUser->fresh()->settings)->toBeNull();

    expect(UserAttribution::where('user_id', $plainUser->id)->exists())->toBeFalse()
        ->and($plainUser->fresh()->settings)->toBe(['date_format' => 'Y-m-d']);
});

it('records tracking and invite attribution in user_attributions on registration', function (): void {
    Queue::fake();

    session()->put('tracking', [
        'source' => 'reddit',
        'medium' => 'social',
        'campaign' => 'launch',
        'id' => 'r-99',
    ]);
    session()->put('invite_token', 'tok-123');

    $user = app(RegistrationService::class)->register([
        'name' => 'AttributedUser',
        'email' => 'attributed@example.com',
        'password' => bcrypt('secret-password'),
    ]);

    $fresh = $user->fresh('attribution');

    expect($fresh->attribution)->not->toBeNull()
        ->and($fresh->attribution->source)->toBe('reddit')
        ->and($fresh->attribution->medium)->toBe('social')
        ->and($fresh->attribution->campaign)->toBe('launch')
        ->and($fresh->attribution->utm_id)->toBe('r-99')
        ->and($fresh->attribution->invited)->toBeTrue()
        ->and($fresh->settings)->not->toHaveKey('tracking')
        ->and($fresh->settings)->not->toHaveKey('invited');
});

it('does not create an attribution row when neither tracking nor invite is present', function (): void {
    Queue::fake();

    $user = app(RegistrationService::class)->register([
        'name' => 'OrganicUser',
        'email' => 'organic@example.com',
        'password' => bcrypt('secret-password'),
    ]);

    expect($user->fresh('attribution')->attribution)->toBeNull();
});
