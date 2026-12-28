<?php

use App\Enums\UiTheme;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach (['parchment', 'slate', 'forest'] as $name) {
            $exists = DB::table('themes')->where('name', $name)->exists();
            if (! $exists) {
                DB::table('themes')->insert([
                    'name' => $name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        Cache::forget(UiTheme::CACHE_KEY);
    }

    public function down(): void
    {
        DB::table('themes')
            ->whereIn('name', ['parchment', 'slate', 'forest'])
            ->delete();

        Cache::forget(UiTheme::CACHE_KEY);
    }
};
