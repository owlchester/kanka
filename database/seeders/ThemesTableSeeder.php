<?php

namespace Database\Seeders;

use App\Enums\UiTheme;
use App\Models\Theme;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class ThemesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $themes = UiTheme::dbNames();
        $created = 0;
        foreach ($themes as $theme) {
            $type = Theme::firstOrNew([
                'name' => $theme,
            ]);
            if (! $type->exists) {
                $type->fill([
                    'name' => $theme,
                ])->save();
                $created++;
            }
        }

        if ($created > 0) {
            Cache::forget(UiTheme::CACHE_KEY);
        }
    }
}
