<?php

namespace App\Services\Campaign;

use App\Enums\CampaignDomainStatus;
use App\Exceptions\TranslatableException;
use App\Jobs\Campaigns\DiscordCustomDomainJob;
use App\Models\CampaignDomain;
use App\Models\User;
use App\Notifications\Header;
use App\Traits\CampaignAware;
use App\Traits\UserAware;
use Illuminate\Support\Facades\DB;

class CustomDomainService
{
    use CampaignAware;
    use UserAware;

    public function userHasEligibleTier(?User $user = null): bool
    {
        $target = $user ?? ($this->hasUser() ? $this->user : null);

        return $target !== null && ($target->isElemental() || $target->hasRole('admin'));
    }

    /**
     * @return array{
     *     tier: bool,
     *     premium: bool,
     *     visibility: bool,
     *     single_campaign: bool,
     *     campaign_available: bool
     * }
     */
    public function eligibility(): array
    {
        return [
            'tier' => $this->userHasEligibleTier(),
            'premium' => $this->campaign->premium(),
            'visibility' => $this->campaign->isPublic() || $this->campaign->isUnlisted(),
            'single_campaign' => ! CampaignDomain::where('user_id', $this->user->id)
                ->where('campaign_id', '!=', $this->campaign->id)
                ->exists(),
            'campaign_available' => ! CampaignDomain::where('campaign_id', $this->campaign->id)
                ->where('user_id', '!=', $this->user->id)
                ->exists(),
        ];
    }

    public function isEligible(): bool
    {
        return ! in_array(false, $this->eligibility(), true);
    }

    /**
     * @throws TranslatableException
     */
    public function request(string $rawDomain): CampaignDomain
    {
        if (! $this->isEligible()) {
            throw new TranslatableException('campaigns/custom-domain.errors.ineligible');
        }

        $normalized = CampaignDomain::normalize($rawDomain);

        /** @var CampaignDomain $campaignDomain */
        $campaignDomain = DB::transaction(function () use ($normalized): CampaignDomain {
            $existing = CampaignDomain::where('campaign_id', $this->campaign->id)->first();
            if ($existing !== null) {
                $existing->update([
                    'domain' => $normalized,
                    'status' => CampaignDomainStatus::Pending,
                    'verified_at' => null,
                    'grace_ends_at' => null,
                    'external_hostname_id' => null,
                ]);

                return $existing->refresh();
            }

            return CampaignDomain::create([
                'campaign_id' => $this->campaign->id,
                'user_id' => $this->user->id,
                'domain' => $normalized,
                'status' => CampaignDomainStatus::Pending,
            ]);
        });

        DiscordCustomDomainJob::dispatch($campaignDomain);

        return $campaignDomain;
    }

    public function remove(): void
    {
        CampaignDomain::where('campaign_id', $this->campaign->id)
            ->get()
            ->each
            ->delete();
    }

    public function activate(CampaignDomain $campaignDomain): CampaignDomain
    {
        $campaignDomain->update([
            'status' => CampaignDomainStatus::Active,
            'verified_at' => now(),
            'grace_ends_at' => null,
        ]);

        $campaignDomain->loadMissing(['campaign', 'user']);
        $campaignDomain->user?->notify(new Header(
            'campaign.custom_domain.activated',
            'fa-regular fa-globe',
            'green',
            [
                'domain' => $campaignDomain->domain,
                'campaign' => $campaignDomain->campaign->name ?? '',
            ]
        ));

        return $campaignDomain->refresh();
    }

    public function suspend(CampaignDomain $campaignDomain): CampaignDomain
    {
        $campaignDomain->update([
            'status' => CampaignDomainStatus::Suspended,
            'grace_ends_at' => null,
        ]);

        $campaignDomain->loadMissing(['campaign', 'user']);
        $campaignDomain->user?->notify(new Header(
            'campaign.custom_domain.suspended',
            'fa-regular fa-globe',
            'orange',
            [
                'domain' => $campaignDomain->domain,
                'campaign' => $campaignDomain->campaign->name ?? '',
            ]
        ));

        return $campaignDomain->refresh();
    }

    public function startGracePeriod(CampaignDomain $campaignDomain): CampaignDomain
    {
        if ($campaignDomain->status === CampaignDomainStatus::Pending) {
            return $this->suspend($campaignDomain);
        }

        if ($campaignDomain->status !== CampaignDomainStatus::Active || $campaignDomain->grace_ends_at !== null) {
            return $campaignDomain;
        }

        $days = max(1, (int) config('domains.custom.grace_days', 14));

        $campaignDomain->update([
            'grace_ends_at' => now()->addDays($days),
        ]);

        $campaignDomain->loadMissing(['campaign', 'user']);
        $campaignDomain->user?->notify(new Header(
            'campaign.custom_domain.grace_period',
            'fa-regular fa-globe',
            'orange',
            [
                'domain' => $campaignDomain->domain,
                'campaign' => $campaignDomain->campaign->name ?? '',
                'days' => $days,
            ]
        ));

        return $campaignDomain->refresh();
    }

    public function clearGracePeriodIfEligible(CampaignDomain $campaignDomain): void
    {
        $campaignDomain->loadMissing(['campaign', 'user']);

        if (
            $campaignDomain->status === CampaignDomainStatus::Active
            && $campaignDomain->grace_ends_at !== null
            && $campaignDomain->campaign !== null
            && $campaignDomain->campaign->premium()
            && $this->userHasEligibleTier($campaignDomain->user)
        ) {
            $campaignDomain->update([
                'grace_ends_at' => null,
            ]);
        }
    }

    public function handleUserLostEligibility(): void
    {
        if (! $this->hasUser() || $this->userHasEligibleTier()) {
            return;
        }

        $domain = CampaignDomain::where('user_id', $this->user->id)->first();
        if ($domain !== null) {
            $this->startGracePeriod($domain);
        }
    }

    public function handleUserRestoredEligibility(): void
    {
        if (! $this->hasUser()) {
            return;
        }

        $domain = CampaignDomain::where('user_id', $this->user->id)->first();
        if ($domain !== null) {
            $this->clearGracePeriodIfEligible($domain);
        }
    }

    public function handleCampaignLostPremium(): void
    {
        $domain = CampaignDomain::where('campaign_id', $this->campaign->id)->first();
        if ($domain !== null) {
            $this->startGracePeriod($domain);
        }
    }

    public function handleCampaignRestoredPremium(): void
    {
        $domain = CampaignDomain::where('campaign_id', $this->campaign->id)->first();
        if ($domain !== null) {
            $this->clearGracePeriodIfEligible($domain);
        }
    }

    public function handleUserLeftCampaign(): void
    {
        if (! $this->hasUser()) {
            return;
        }

        CampaignDomain::where('campaign_id', $this->campaign->id)
            ->where('user_id', $this->user->id)
            ->get()
            ->each
            ->delete();
    }

    public function expireGracePeriods(): int
    {
        $suspended = 0;

        $domains = CampaignDomain::with(['campaign', 'user'])
            ->where('status', CampaignDomainStatus::Active)
            ->whereNotNull('grace_ends_at')
            ->where('grace_ends_at', '<=', now())
            ->get();

        foreach ($domains as $domain) {
            if (
                $domain->campaign !== null
                && $domain->campaign->premium()
                && $this->userHasEligibleTier($domain->user)
            ) {
                $domain->update(['grace_ends_at' => null]);

                continue;
            }

            $this->suspend($domain);
            $suspended++;
        }

        return $suspended;
    }
}
