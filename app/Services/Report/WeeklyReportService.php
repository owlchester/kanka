<?php

namespace App\Services\Report;

use App\Models\Entity;
use App\Models\UserLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

class WeeklyReportService extends BaseReportService
{
    public function name(): string
    {
        return 'Weekly Report';
    }

    public function getStats(Carbon $start, Carbon $end): array
    {
        // Campaign Creators: new users who created at least one campaign
        $campaignCreators = DB::table('users')
            ->join('campaigns', 'campaigns.created_by', '=', 'users.id')
            ->whereBetween('users.created_at', [$start, $end])
            ->whereNull('campaigns.deleted_at')
            ->distinct()
            ->count('users.id');

        $newUsers = DB::table('users')
            ->whereBetween('created_at', [$start, $end])
            ->count();

        // Organic: campaign creators with no referral source
        $organic = DB::table('users')
            ->join('campaigns', 'campaigns.created_by', '=', 'users.id')
            ->whereBetween('users.created_at', [$start, $end])
            ->whereNull('campaigns.deleted_at')
            ->whereNull('users.referred_by')
            ->distinct()
            ->count('users.id');

        // Onboarding completed: campaign creators with onboarding_completed event
        $onboarding = DB::table('users')
            ->join('campaigns', 'campaigns.created_by', '=', 'users.id')
            ->join('campaign_events', function ($join) {
                $join->on('campaign_events.created_by', '=', 'users.id')
                    ->where('campaign_events.event', '=', 'onboarding_completed');
            })
            ->whereBetween('users.created_at', [$start, $end])
            ->whereNull('campaigns.deleted_at')
            ->distinct()
            ->count('users.id');

        // 3+ Entities: campaign creators who created 3 or more user entities
        $entities3Plus = DB::table('users')
            ->join('campaigns', 'campaigns.created_by', '=', 'users.id')
            ->whereBetween('users.created_at', [$start, $end])
            ->whereNull('campaigns.deleted_at')
            ->whereIn('users.id', function ($query) {
                $query->select('created_by')
                    ->from('entities')
                    ->whereIn('source', Entity::USER_CREATED_SOURCES)
                    ->whereNull('deleted_at')
                    ->groupBy('created_by')
                    ->havingRaw('COUNT(*) >= 3');
            })
            ->distinct()
            ->count('users.id');

        $nextDayLoginSql = DB::connection()->getDriverName() === 'sqlite'
            ? "users.last_login_at > datetime(users.created_at, '+1 day')"
            : 'users.last_login_at > users.created_at + INTERVAL 1 DAY';

        // Second Login: campaign creators who returned at least 24 hours after registration
        $secondLogin = DB::table('users')
            ->join('campaigns', 'campaigns.created_by', '=', 'users.id')
            ->whereBetween('users.created_at', [$start, $end])
            ->whereNull('campaigns.deleted_at')
            ->whereNotNull('users.last_login_at')
            ->whereRaw($nextDayLoginSql)
            ->distinct()
            ->count('users.id');

        // Subscribed: campaign creators with an active subscription
        $subscribed = DB::table('users')
            ->join('campaigns', 'campaigns.created_by', '=', 'users.id')
            ->join('subscriptions', 'subscriptions.user_id', '=', 'users.id')
            ->whereBetween('users.created_at', [$start, $end])
            ->whereNull('campaigns.deleted_at')
            ->distinct()
            ->count('users.id');

        // Engagement. User logs preserve activity from previous weeks, unlike last_login_at.
        $weeklyActiveUsers = config('logging.enabled')
            ? UserLog::query()
                ->logins()
                ->whereBetween('created_at', [$start, $end])
                ->distinct('user_id')
                ->count('user_id')
            : DB::table('users')
                ->whereBetween('last_login_at', [$start, $end])
                ->whereRaw($nextDayLoginSql)
                ->count();

        $activeCampaigns = DB::table('campaigns')
            ->whereBetween('updated_at', [$start, $end])
            ->whereNull('deleted_at')
            ->count();

        $entitiesCreated = DB::table('entities')
            ->whereIn('source', Entity::USER_CREATED_SOURCES)
            ->whereBetween('created_at', [$start, $end])
            ->whereNull('deleted_at')
            ->count();

        return [
            'campaign_creators' => $campaignCreators,
            'organic' => $organic,
            'referred' => max(0, $campaignCreators - $organic),
            'invited_only' => max(0, $newUsers - $campaignCreators),
            'onboarding' => $onboarding,
            'entities_3plus' => $entities3Plus,
            'second_login' => $secondLogin,
            'subscribed' => $subscribed,
            'weekly_active_users' => $weeklyActiveUsers,
            'active_campaigns' => $activeCampaigns,
            'entities_created' => $entitiesCreated,
        ];
    }

    public function buildTerminalLines(array $current, array $previous): array
    {
        return [
            '<info>🚀 ACTIVATION FUNNEL</info>',
            'Campaign Creators → Onboarding → 3+ Entities → Second Login → Subscribe',
            $this->formatFunnelRow($current),
            '',
            sprintf(
                'Note: %s creators = %s organic + %s referred',
                Number::format($current['campaign_creators']),
                Number::format($current['organic']),
                Number::format($current['referred'])
            ),
            sprintf('      (Excludes %s invited-only users)', Number::format($current['invited_only'])),
            '',
            'vs Last Week:',
            $this->formatFunnelRow($previous),
            '',
            $this->buildTrendsLine($current, $previous),
            '',
            str_repeat('━', 26),
            '<info>📈 ENGAGEMENT</info>',
            $this->formatMetricLine('Weekly Active Users', $current['weekly_active_users'], $previous['weekly_active_users']),
            $this->formatMetricLine('Active Campaigns', $current['active_campaigns'], $previous['active_campaigns']),
            $this->formatMetricLine('Entities Created', $current['entities_created'], $previous['entities_created']),
        ];
    }

    public function buildDiscordBody(array $current, array $previous): string
    {
        return implode("\n", [
            '🚀 **ACTIVATION FUNNEL**',
            'Campaign Creators → Onboarding → 3+ Entities → Second Login → Subscribe',
            $this->formatFunnelRow($current),
            '',
            sprintf(
                'Note: %s creators = %s organic + %s referred',
                Number::format($current['campaign_creators']),
                Number::format($current['organic']),
                Number::format($current['referred'])
            ),
            sprintf('      (Excludes %s invited-only users)', Number::format($current['invited_only'])),
            '',
            'vs Last Week:',
            $this->formatFunnelRow($previous),
            '',
            strip_tags($this->buildTrendsLine($current, $previous)),
            '',
            str_repeat('━', 26),
            '📈 **ENGAGEMENT**',
            $this->formatMetricText('Weekly Active Users', $current['weekly_active_users'], $previous['weekly_active_users']),
            $this->formatMetricText('Active Campaigns', $current['active_campaigns'], $previous['active_campaigns']),
            $this->formatMetricText('Entities Created', $current['entities_created'], $previous['entities_created']),
        ]);
    }

    private function formatFunnelRow(array $stats): string
    {
        $base = $stats['campaign_creators'];

        return sprintf(
            '%s → %s (%s%%) → %s (%s%%) → %s (%s%%) → %s (%s%%)',
            Number::format($base),
            Number::format($stats['onboarding']),
            $this->pct($stats['onboarding'], $base),
            Number::format($stats['entities_3plus']),
            $this->pct($stats['entities_3plus'], $base),
            Number::format($stats['second_login']),
            $this->pct($stats['second_login'], $base),
            Number::format($stats['subscribed']),
            $this->pct($stats['subscribed'], $base)
        );
    }

    private function buildTrendsLine(array $current, array $previous): string
    {
        $parts = [
            'Signups ' . $this->getGrowthIndicator($this->calculateGrowth($current['campaign_creators'], $previous['campaign_creators'])),
            'Onboarding ' . $this->getGrowthIndicator($this->calculateGrowth($current['onboarding'], $previous['onboarding'])),
            'Entities ' . $this->getGrowthIndicator($this->calculateGrowth($current['entities_3plus'], $previous['entities_3plus'])),
            'Second Login ' . $this->getGrowthIndicator($this->calculateGrowth($current['second_login'], $previous['second_login'])),
            'Conversion ' . $this->getGrowthIndicator($this->calculateGrowth($current['subscribed'], $previous['subscribed'])),
        ];

        return 'Trends: ' . implode(' | ', $parts);
    }

    private function pct(int $value, int $base): string
    {
        if ($base === 0) {
            return '0.0';
        }

        return Number::format(($value / $base) * 100, 1);
    }
}
