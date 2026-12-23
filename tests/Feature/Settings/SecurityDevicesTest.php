<?php

use App\Models\User;
use App\Models\UserDevice;
use App\Services\Auth\DeviceService;

it('displays each device app badge and revokes only the selected app session', function (): void {
    $this->asUser();
    /** @var User $user */
    $user = auth()->user();

    $kankaDevice = UserDevice::query()->create([
        'user_id' => $user->id,
        'app' => 'kanka',
        'token' => 'kanka-token-123',
        'ip_address' => '10.0.0.1',
        'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/120.0.0.0',
        'last_active_at' => now(),
    ]);

    $adminDevice = UserDevice::query()->create([
        'user_id' => $user->id,
        'app' => 'admin',
        'token' => 'admin-token-456',
        'ip_address' => '10.0.0.2',
        'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/120.0.0.0',
        'last_active_at' => now()->subMinute(),
    ]);

    $pluginsDevice = UserDevice::query()->create([
        'user_id' => $user->id,
        'app' => 'plugins',
        'token' => 'plugins-token-789',
        'ip_address' => '10.0.0.3',
        'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/120.0.0.0',
        'last_active_at' => now()->subMinutes(2),
    ]);

    $authDevice = UserDevice::query()->create([
        'user_id' => $user->id,
        'app' => 'auth',
        'token' => 'auth-token-000',
        'ip_address' => '10.0.0.4',
        'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/120.0.0.0',
        'last_active_at' => now()->subMinutes(3),
    ]);

    $this->actingAs($user, 'web')
        ->withUnencryptedCookie(DeviceService::COOKIE_NAME, $kankaDevice->token)
        ->get(route('settings.security'))
        ->assertOk()
        ->assertSee('Kanka')
        ->assertSee('Admin')
        ->assertSee('Plugins')
        ->assertDontSee('Auth')
        ->assertSee(__('settings/security.devices.current'));

    $this->withUnencryptedCookie(DeviceService::COOKIE_NAME, $kankaDevice->token)
        ->delete(route('settings.security.revoke', $adminDevice))
        ->assertRedirect(route('settings.security'));

    $this->assertDatabaseMissing('user_devices', ['id' => $adminDevice->id]);
    $this->assertDatabaseHas('user_devices', ['id' => $kankaDevice->id]);
    $this->assertDatabaseHas('user_devices', ['id' => $pluginsDevice->id]);
    $this->assertDatabaseHas('user_devices', ['id' => $authDevice->id]);

    $this->actingAs($user, 'web')
        ->withUnencryptedCookie(DeviceService::COOKIE_NAME, $kankaDevice->token)
        ->delete(route('settings.security.revoke-others'))
        ->assertRedirect(route('settings.security'));

    $this->assertDatabaseHas('user_devices', ['id' => $kankaDevice->id]);
    $this->assertDatabaseMissing('user_devices', ['id' => $pluginsDevice->id]);
    $this->assertDatabaseMissing('user_devices', ['id' => $authDevice->id]);
});
