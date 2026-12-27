<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array PROFILE_KEYS = [
        'marketplace_name',
        'pronouns',
        'link',
        'hide_subscription',
    ];

    public function up(): void
    {
        DB::table('users')
            ->select(['id', 'settings', 'profile'])
            ->where(function ($query) {
                foreach (self::PROFILE_KEYS as $key) {
                    $query->orWhere('settings', 'like', '%"' . $key . '"%');
                }
            })
            ->orderBy('id')
            ->chunkById(500, function ($users): void {
                foreach ($users as $user) {
                    if (! is_string($user->settings) || $user->settings === '') {
                        continue;
                    }

                    $settings = json_decode($user->settings, true);
                    if (! is_array($settings)) {
                        continue;
                    }

                    $profile = is_string($user->profile) && $user->profile !== ''
                        ? json_decode($user->profile, true)
                        : [];
                    if (! is_array($profile)) {
                        $profile = [];
                    }

                    $changed = false;

                    foreach (self::PROFILE_KEYS as $key) {
                        if (! array_key_exists($key, $settings)) {
                            continue;
                        }

                        $value = $settings[$key];
                        unset($settings[$key]);
                        $changed = true;

                        if (! empty($value) && ! array_key_exists($key, $profile)) {
                            $profile[$key] = $key === 'hide_subscription' ? (bool) $value : $value;
                        }
                    }

                    if (! $changed) {
                        continue;
                    }

                    DB::table('users')
                        ->where('id', $user->id)
                        ->update([
                            'settings' => empty($settings) ? null : json_encode($settings),
                            'profile' => empty($profile) ? null : json_encode($profile),
                        ]);
                }
            });
    }

    public function down(): void {}
};
