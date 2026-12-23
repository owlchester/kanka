<?php

namespace App\Services\Campaign;

use App\Enums\EntityTypeCode;
use App\Enums\SpotlightStatus;
use App\Models\CampaignPlugin;
use App\Models\Entity;
use App\Models\EntityTag;
use App\Models\EntityType;
use App\Models\MapMarker;
use App\Models\Relation;
use App\Models\Scopes\AclScope;
use App\Models\Spotlight;
use App\Traits\CampaignAware;
use Illuminate\Support\Facades\Cache;

class AchievementService
{
    use CampaignAware;

    protected array $primaryTargets = [25, 50, 100, 250, 500];
    // protected $primaryTargets = [2, 5, 10, 25, 40];

    protected array $secondaryTargets = [10, 20, 45, 100, 200];

    protected array $tertiaryTargets = [1, 2, 5, 10, 20];
    // protected $secondaryTargets = [1, 2, 3, 4, 5];

    protected array $modules;

    public function stats(): array|false
    {
        if (! $this->campaign->superboosted()) {
            return false;
        }

        $cacheKey = 'campaign_' . $this->campaign->id . '_achievements';

        if (Cache::has($cacheKey) && app()->isProduction()) {
            return Cache::get($cacheKey);
        }

        $characters = $this->entityCount(EntityTypeCode::Character->id()) + $this->random();
        $locations = $this->entityCount(EntityTypeCode::Location->id()) + $this->random();
        $creatures = $this->entityCount(EntityTypeCode::Creature->id()) + $this->random();
        $families = $this->entityCount(EntityTypeCode::Family->id()) + $this->random();
        $organisations = $this->entityCount(EntityTypeCode::Organisation->id()) + $this->random();
        $dead = $this->entityCount(EntityTypeCode::Character->id(), 3) + $this->random(10, 30);
        $calendars = $this->entityCount(EntityTypeCode::Calendar->id()) + $this->random(5, 15);
        $events = $this->entityCount(EntityTypeCode::Event->id()) + $this->random();

        $tags = $this->taggedEntities() + $this->random();
        $plugins = $this->plugins() + $this->random(2, 9);
        $connections = $this->connections() + $this->random(30, 60);
        $markers = $this->markers() + $this->random(30, 60);

        $this->loadModules();

        /** @var ?Spotlight $spotlight */
        $spotlight = $this->campaign->spotlight()
            ->where('status', SpotlightStatus::active)
            ->first();

        $stats = [
            'spotlighted' => [
                'icon' => 'fa-duotone fa-stars',
                'amount' => $spotlight ? 1 : 0,
                'target' => 1,
                'level' => $spotlight ? 5 : 0,
                'history' => 'spotlighted',
                'url' => $spotlight?->url,
            ],
            'characters' => [
                'icon' => $this->modules['character']->icon(),
                'amount' => $characters,
                'target' => $this->target($characters),
                'level' => $this->level($characters),
                'module' => $this->moduleName('character'),
            ],
            'locations' => [
                'icon' => $this->modules['location']->icon(),
                'amount' => $locations,
                'target' => $this->target($locations),
                'level' => $this->level($locations),
                'module' => $this->moduleName('location'),
            ],
            'creatures' => [
                'icon' => $this->modules['creature']->icon(),
                'amount' => $creatures,
                'target' => $this->target($creatures),
                'level' => $this->level($creatures),
                'module' => $this->moduleName('creature'),
            ],
            'families' => [
                'icon' => $this->modules['family']->icon(),
                'amount' => $families,
                'target' => $this->target($families, 2),
                'level' => $this->level($families, 2),
                'module' => $this->moduleName('family'),
            ],
            'organisations' => [
                'icon' => $this->modules['organisation']->icon(),
                'amount' => $organisations,
                'target' => $this->target($organisations, 2),
                'level' => $this->level($organisations, 2),
                'module' => $this->moduleName('organisation'),
            ],
            'calendars' => [
                'icon' => $this->modules['calendar']->icon(),
                'amount' => $calendars,
                'target' => $this->target($calendars, 3),
                'level' => $this->level($calendars, 3),
                'module' => $this->moduleName('calendar'),
            ],
            'events' => [
                'icon' => $this->modules['event']->icon(),
                'amount' => $events,
                'target' => $this->target($events, 2),
                'level' => $this->level($events, 2),
                'module' => $this->moduleName('event'),
            ],
            'dead' => [
                'icon' => 'fa-regular fa-skull',
                'amount' => $dead,
                'target' => $this->target($dead, 2),
                'level' => $this->level($dead, 2),
                'history' => 'dead',
            ],
            'tags' => [
                'icon' => $this->modules['tag']->icon(),
                'amount' => $tags,
                'target' => $this->target($tags, 1),
                'level' => $this->level($tags, 1),
                'history' => 'tagged',
            ],
            'plugins' => [
                'icon' => 'fa-duotone fa-store',
                'amount' => $plugins,
                'target' => $this->target($plugins, 3),
                'level' => $this->level($plugins, 3),
                'history' => 'plugins',
            ],
            'markers' => [
                'icon' => 'fa-duotone fa-map-location',
                'amount' => $markers,
                'target' => $this->target($markers, 2),
                'level' => $this->level($markers, 2),
                'history' => 'markers',
            ],
            'connections' => [
                'icon' => 'fa-duotone fa-heart',
                'amount' => $connections,
                'target' => $this->target($connections, 2),
                'level' => $this->level($connections, 2),
                'history' => 'connections',
            ],
        ];

        // Calc progress
        foreach ($stats as $key => $stat) {
            $stats[$key]['progress'] = ($stat['amount'] / $stat['target']) * 100;
        }

        // Reorder
        uasort($stats, function ($a, $b) {
            if ($a['level'] == $b['level']) {
                return 0;
            }

            return ($a['level'] < $b['level']) ? 1 : -1;
        });

        Cache::put($cacheKey, $stats, 86400);

        return $stats;
    }

    protected function entityCount(int $typeId, ?int $statusId = null): int
    {
        return Entity::query()
            ->withoutGlobalScope(AclScope::class)
            ->where('campaign_id', $this->campaign->id)
            ->where('type_id', $typeId)
            ->when($statusId, fn ($query) => $query->where('status_id', $statusId))
            ->count();
    }

    public function target(int $amount, int $level = 1): int
    {
        $targets = $level == 1 ? $this->primaryTargets : ($level == 2 ? $this->secondaryTargets : $this->tertiaryTargets);

        $last = 20;
        foreach ($targets as $target) {
            if ($amount < $target) {
                return $target;
            }
            $last = $target;
        }

        return $last;
    }

    public function level(int $amount, int $level = 1): int
    {
        $targets = $level == 1 ? $this->primaryTargets : ($level == 2 ? $this->secondaryTargets : $this->tertiaryTargets);
        $level = 0;
        foreach ($targets as $target) {
            if ($amount >= $target) {
                $level++;
            }
        }

        return $level;
    }

    public function title(int $amount, int $level = 1): string
    {
        $targets = $level == 1 ? $this->primaryTargets : ($level == 2 ? $this->secondaryTargets : $this->tertiaryTargets);
        foreach ($targets as $target) {
            if ($amount > $target) {
                $level++;
            }
        }

        return __('campaigns/stats.titles.' . ($level == 1 ? 'primary' : ($level == 2 ? 'secondary' : 'tertiary')) . '.' . $level);
    }

    public function achievements(): array
    {
        $dead = $this->campaign->characters()->whereHas('entity', fn ($q) => $q->where('entities.status_id', 3))->count();
        $calendars = $this->campaign->calendars()->count();

        $achievements = [
            'dead' => [
                'title' => __('campaigns/stats.achievements.murderer.title'),
                'goal' => __('campaigns/stats.achievements.murderer.goal'),
                'amount' => $dead,
                'target' => 100,
                'icon' => 'fa-regular fa-skull',
            ],
            'calendars' => [
                'title' => __('campaigns/stats.achievements.calendars.title'),
                'goal' => __('campaigns/stats.achievements.calendars.goal'),
                'amount' => $calendars,
                'target' => 3,
                'icon' => 'fa-regular fa-calendar',
            ],
        ];

        // Success rate
        foreach ($achievements as $key => $achievement) {
            $achievements[$key]['score'] = $achievement['amount'] > $achievement['target'] ? 100 : ($achievement['amount'] / $achievement['target']);
        }

        // Reorder by achieved or close
        usort($achievements, function ($a, $b) {
            return strcmp((string) $a['score'], (string) $b['score']);
        });

        return $achievements;
    }

    protected function taggedEntities(): int
    {
        return EntityTag::leftJoin('entities as e', 'e.id', 'entity_tags.entity_id')
            ->where('e.campaign_id', $this->campaign->id)
            ->whereNull('e.deleted_at')
            ->count();
    }

    protected function plugins(): int
    {
        return CampaignPlugin::where('campaign_id', $this->campaign->id)
            ->count();
    }

    protected function connections(): int
    {
        return Relation::where('campaign_id', $this->campaign->id)
            ->whereNull('mirror_id')
            ->count();
    }

    protected function markers(): int
    {
        return MapMarker::leftJoin('maps as m', 'm.id', 'map_markers.map_id')
            ->join('entities as e', function ($join) {
                $join->on('e.entity_id', '=', 'm.id')
                    ->where('e.type_id', EntityTypeCode::Map->id());
            })
            ->where('m.campaign_id', $this->campaign->id)
            ->whereNull('e.deleted_at')
            ->count();
    }

    protected function moduleName(string $module): array
    {
        /** @var EntityType $entityType */
        $entityType = $this->modules[$module];

        return [
            'singular' => $entityType->name(),
            'plural' => $entityType->plural(),
        ];
    }

    protected function random(int $min = 50, int $max = 4000): int
    {
        if (app()->isProduction()) {
            return 0;
        }

        return mt_rand($min, $max);
    }

    protected function loadModules(): void
    {
        /** @var EntityType $module */
        foreach (EntityType::default()->get() as $module) {
            $this->modules[$module->code] = $module;
        }
    }
}
