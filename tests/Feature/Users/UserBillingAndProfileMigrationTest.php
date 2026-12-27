<?php

use App\Models\User;
use App\Models\UserBillingInfo;
use Illuminate\Support\Facades\DB;

it('backfills user_billing_info from settings.currency and profile.billing', function (): void {
    $migration = require database_path('migrations/2026_12_27_130000_create_user_billing_info_table.php');
    $migration->down();

    $bothUser = User::factory()->create();
    DB::table('users')->where('id', $bothUser->id)->update([
        'settings' => json_encode(['currency' => 'EUR', 'editor' => 'tiptap']),
        'profile' => json_encode(['bio' => 'Worldbuilder', 'billing' => "Acme Corp\n123 Main St"]),
    ]);

    $currencyOnlyUser = User::factory()->create();
    DB::table('users')->where('id', $currencyOnlyUser->id)->update([
        'settings' => json_encode(['currency' => 'brl']),
        'profile' => null,
    ]);

    $billingOnlyUser = User::factory()->create();
    DB::table('users')->where('id', $billingOnlyUser->id)->update([
        'settings' => null,
        'profile' => json_encode(['billing' => 'VAT 12345']),
    ]);

    $plainUser = User::factory()->create();
    DB::table('users')->where('id', $plainUser->id)->update([
        'settings' => json_encode(['date_format' => 'Y-m-d']),
        'profile' => json_encode(['bio' => 'Just a bio']),
    ]);

    $migration->up();

    $bothInfo = UserBillingInfo::where('user_id', $bothUser->id)->first();
    expect($bothInfo)->not->toBeNull()
        ->and($bothInfo->currency)->toBe('eur')
        ->and($bothInfo->invoice_details)->toBe("Acme Corp\n123 Main St")
        ->and($bothUser->fresh()->settings->toArray())->toBe(['editor' => 'tiptap'])
        ->and($bothUser->fresh()->profile)->toBe(['bio' => 'Worldbuilder']);

    $currencyOnlyInfo = UserBillingInfo::where('user_id', $currencyOnlyUser->id)->first();
    expect($currencyOnlyInfo)->not->toBeNull()
        ->and($currencyOnlyInfo->currency)->toBe('brl')
        ->and($currencyOnlyInfo->invoice_details)->toBeNull()
        ->and($currencyOnlyUser->fresh()->settings->toArray())->toBe([]);

    $billingOnlyInfo = UserBillingInfo::where('user_id', $billingOnlyUser->id)->first();
    expect($billingOnlyInfo)->not->toBeNull()
        ->and($billingOnlyInfo->currency)->toBeNull()
        ->and($billingOnlyInfo->invoice_details)->toBe('VAT 12345')
        ->and($billingOnlyUser->fresh()->profile)->toBeNull();

    expect(UserBillingInfo::where('user_id', $plainUser->id)->exists())->toBeFalse()
        ->and($plainUser->fresh()->settings->toArray())->toBe(['date_format' => 'Y-m-d'])
        ->and($plainUser->fresh()->profile)->toBe(['bio' => 'Just a bio']);
});

it('consolidates public profile fields from settings into profile', function (): void {
    $migration = require database_path('migrations/2026_12_27_130100_consolidate_user_profile_fields.php');

    $user = User::factory()->create();
    DB::table('users')->where('id', $user->id)->update([
        'settings' => json_encode([
            'marketplace_name' => 'LoreMaster',
            'pronouns' => 'they/them',
            'link' => 'https://example.com',
            'hide_subscription' => 1,
            'editor' => 'tiptap',
        ]),
        'profile' => json_encode([
            'bio' => 'Creates worlds',
        ]),
    ]);

    $migration->up();

    $fresh = $user->fresh();
    expect($fresh->profile)->toBe([
        'bio' => 'Creates worlds',
        'marketplace_name' => 'LoreMaster',
        'pronouns' => 'they/them',
        'link' => 'https://example.com',
        'hide_subscription' => true,
    ])
        ->and($fresh->settings->toArray())->toBe(['editor' => 'tiptap'])
        ->and($fresh->displayName())->toBe('LoreMaster');
});

it('saves public profile fields into users.profile without polluting users.settings', function (): void {
    $user = User::factory()->create([
        'name' => 'OriginalName',
        'settings' => ['editor' => 'tiptap'],
    ]);

    $this->actingAs($user)
        ->patch(route('settings.profile-process'), [
            'name' => 'OriginalName',
            'has_last_login_sharing' => 1,
            'profile' => [
                'marketplace_name' => 'Cartographer',
                'pronouns' => 'she/her',
                'bio' => 'Maps and lore',
                'link' => 'https://example.org',
                'hide_subscription' => 1,
            ],
        ])
        ->assertRedirect(route('settings.profile'));

    $fresh = $user->fresh();
    expect($fresh->displayName())->toBe('Cartographer')
        ->and($fresh->profile)->toMatchArray([
            'marketplace_name' => 'Cartographer',
            'pronouns' => 'she/her',
            'bio' => 'Maps and lore',
            'link' => 'https://example.org',
            'hide_subscription' => true,
        ])
        ->and($fresh->settings->toArray())->toBe(['editor' => 'tiptap', 'entry_form_layout' => 'modern']);
});

it('saves invoice details and currency into user_billing_info', function (): void {
    $user = User::factory()->create([
        'settings' => ['editor' => 'tiptap'],
        'profile' => ['bio' => 'Hello'],
    ]);

    $user->updateCurrency('eur');
    $user->updateBillingInfo("<b>Owlchester</b>\nZurich");

    $fresh = $user->fresh('billingInfo');
    expect($fresh->currency())->toBe('eur')
        ->and($fresh->hasCurrency())->toBeTrue()
        ->and($fresh->billingInfo?->invoice_details)->toBe("Owlchester\nZurich")
        ->and($fresh->settings->toArray())->toBe(['editor' => 'tiptap', 'entry_form_layout' => 'modern'])
        ->and($fresh->profile)->toBe(['bio' => 'Hello']);
});
