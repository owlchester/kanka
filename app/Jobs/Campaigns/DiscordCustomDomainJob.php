<?php

namespace App\Jobs\Campaigns;

use App\Models\CampaignDomain;
use App\Services\Discord\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DiscordCustomDomainJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public CampaignDomain $campaignDomain
    ) {}

    public function handle(): void
    {
        $webhook = config('discord.webhooks.admin');
        if (empty($webhook)) {
            return;
        }

        $this->campaignDomain->loadMissing(['campaign', 'user']);
        if ($this->campaignDomain->campaign === null || $this->campaignDomain->user === null) {
            return;
        }

        $adminUrl = rtrim((string) config('domains.custom.admin_url'), '/') . '/campaign-domains/' . $this->campaignDomain->id;

        /** @var NotificationService $service */
        $service = app()->make(NotificationService::class);
        $service
            ->webhook($webhook)
            ->title('Custom domain request: ' . $this->campaignDomain->domain)
            ->content('A subscriber requested a custom domain for their campaign.')
            ->user($this->campaignDomain->user)
            ->description(sprintf(
                'Campaign: %s (#%d) | Domain: %s | Tier: %s',
                $this->campaignDomain->campaign->name,
                $this->campaignDomain->campaign->id,
                $this->campaignDomain->domain,
                $this->campaignDomain->user->pledge ?: 'None',
            ))
            ->url($adminUrl)
            ->send();
    }
}
