<?php

use App\ValueObjects\UserSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $allowed = array_flip(UserSettings::ALLOWED_KEYS);

        DB::table('users')
            ->select(['id', 'settings'])
            ->whereNotNull('settings')
            ->where('settings', '!=', '')
            ->where('settings', '!=', '[]')
            ->where('settings', '!=', '{}')
            ->orderBy('id')
            ->chunkById(1000, function ($users) use ($allowed): void {
                foreach ($users as $user) {
                    $settings = json_decode($user->settings, true);
                    if (! is_array($settings)) {
                        continue;
                    }

                    $filtered = array_intersect_key($settings, $allowed);

                    if (count($filtered) === count($settings)) {
                        continue;
                    }

                    DB::table('users')
                        ->where('id', $user->id)
                        ->update([
                            'settings' => empty($filtered) ? null : json_encode($filtered),
                        ]);
                }
            });
    }

    public function down(): void {}
};
