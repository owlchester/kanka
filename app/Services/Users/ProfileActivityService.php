<?php

namespace App\Services\Users;

use App\Models\EntityLog;
use App\Traits\UserAware;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

class ProfileActivityService
{
    use UserAware;

    public function summary(): ?array
    {
        if (empty($this->user->profile['show_activity'])) {
            return null;
        }

        $today = CarbonImmutable::today('UTC');
        // Leave a day for pruning so the oldest day is also complete.
        $days = min(26 * 7, (int) config('entities.logs_delete') - 1);
        if ($days < 1) {
            return null;
        }

        return Cache::remember(
            "user_{$this->user->id}_profile_activity_{$days}",
            $today->addDay(),
            fn () => $this->calculate($today->subDays($days), $today)
        );
    }

    private function calculate(CarbonImmutable $start, CarbonImmutable $today): array
    {
        $counts = EntityLog::query()
            ->where('created_by', $this->user->id)
            ->whereNull('impersonated_by')
            ->whereIn('action', [
                EntityLog::ACTION_CREATE, EntityLog::ACTION_UPDATE,
                EntityLog::ACTION_CREATE_POST, EntityLog::ACTION_UPDATE_POST,
            ])
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $today)
            ->selectRaw('DATE(created_at) as activity_date, COUNT(*) as total')
            ->groupBy('activity_date')
            ->pluck('total', 'activity_date');

        $current = $longest = 0;
        $days = array_fill(0, $start->isoWeekday() - 1, null);
        for ($date = $start; $date < $today; $date = $date->addDay()) {
            $key = $date->toDateString();
            $count = (int) ($counts[$key] ?? 0);
            $days[$key] = $count;
            $current = $count ? $current + 1 : 0;
            $longest = max($longest, $current);
        }

        return [
            'start' => $start->toDateString(),
            'end' => $today->subDay()->toDateString(),
            'active' => $counts->count(),
            'current' => $current,
            'longest' => $longest,
            'weeks' => array_chunk($days, 7, true),
        ];
    }
}
