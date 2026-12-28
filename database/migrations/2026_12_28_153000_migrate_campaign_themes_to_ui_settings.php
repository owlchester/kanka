<?php

use App\Enums\UiTheme;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('themes') && Schema::hasColumn('campaigns', 'theme_id')) {
            $themeMap = DB::table('themes')->pluck('name', 'id');

            DB::table('campaigns')
                ->whereNotNull('theme_id')
                ->select(['id', 'theme_id', 'ui_settings'])
                ->orderBy('id')
                ->chunkById(500, function ($campaigns) use ($themeMap): void {
                    foreach ($campaigns as $campaign) {
                        $rawName = $themeMap[$campaign->theme_id] ?? null;
                        $resolved = is_string($rawName) ? UiTheme::fromInput($rawName) : null;
                        if ($resolved === null) {
                            continue;
                        }

                        $uiSettings = is_string($campaign->ui_settings)
                            ? (json_decode($campaign->ui_settings, true) ?: [])
                            : [];
                        $uiSettings['theme'] = $resolved->value;

                        DB::table('campaigns')
                            ->where('id', $campaign->id)
                            ->update(['ui_settings' => json_encode($uiSettings)]);
                    }
                });

            foreach (Schema::getForeignKeys('campaigns') as $foreignKey) {
                if (in_array('theme_id', $foreignKey['columns'], true)) {
                    Schema::table('campaigns', function (Blueprint $table) use ($foreignKey): void {
                        $table->dropForeign(
                            Schema::getConnection()->getDriverName() === 'sqlite'
                                ? $foreignKey['columns']
                                : $foreignKey['name']
                        );
                    });
                }
            }

            if (Schema::hasIndex('campaigns', 'campaigns_theme_id_foreign')) {
                Schema::table('campaigns', function (Blueprint $table): void {
                    $table->dropIndex('campaigns_theme_id_foreign');
                });
            }

            Schema::table('campaigns', function (Blueprint $table): void {
                $table->dropColumn('theme_id');
            });
        }

        Schema::dropIfExists('themes');
        Cache::forget(UiTheme::CACHE_KEY);
    }

    public function down(): void
    {
        if (! Schema::hasTable('themes')) {
            Schema::create('themes', function (Blueprint $table): void {
                $table->increments('id');
                $table->string('name');
                $table->timestamps();
                $table->softDeletes();
            });

            $now = now();
            foreach (UiTheme::dbNames() as $name) {
                DB::table('themes')->insert([
                    'name' => $name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (! Schema::hasColumn('campaigns', 'theme_id')) {
            Schema::table('campaigns', function (Blueprint $table): void {
                $table->unsignedInteger('theme_id')->nullable();
                $table->foreign('theme_id')->references('id')->on('themes')->onDelete('set null');
            });

            $themeIds = DB::table('themes')->pluck('id', 'name');
            DB::table('campaigns')
                ->whereNotNull('ui_settings')
                ->select(['id', 'ui_settings'])
                ->orderBy('id')
                ->chunkById(500, function ($campaigns) use ($themeIds): void {
                    foreach ($campaigns as $campaign) {
                        $uiSettings = json_decode((string) $campaign->ui_settings, true);
                        if (! is_array($uiSettings) || empty($uiSettings['theme'])) {
                            continue;
                        }

                        $resolved = UiTheme::fromInput((string) $uiSettings['theme']);
                        if ($resolved === null) {
                            continue;
                        }

                        $themeId = $themeIds[$resolved->dbName()] ?? null;
                        if ($themeId === null) {
                            continue;
                        }

                        unset($uiSettings['theme']);
                        DB::table('campaigns')
                            ->where('id', $campaign->id)
                            ->update([
                                'theme_id' => $themeId,
                                'ui_settings' => json_encode($uiSettings),
                            ]);
                    }
                });
        }

        Cache::forget(UiTheme::CACHE_KEY);
    }
};
