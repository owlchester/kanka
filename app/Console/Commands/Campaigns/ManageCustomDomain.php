<?php

namespace App\Console\Commands\Campaigns;

use App\Models\CampaignDomain;
use App\Services\Campaign\CustomDomainService;
use Illuminate\Console\Command;

class ManageCustomDomain extends Command
{
    /**
     * @var string
     */
    protected $signature = 'campaigns:custom-domain {action : activate|suspend|delete} {domain : Custom domain hostname}';

    /**
     * @var string
     */
    protected $description = 'Activate, suspend, or delete a campaign custom domain';

    public function handle(CustomDomainService $service): int
    {
        $action = (string) $this->argument('action');
        $domainInput = (string) $this->argument('domain');
        $normalized = CampaignDomain::normalize($domainInput);

        if (! in_array($action, ['activate', 'suspend', 'delete'], true)) {
            $this->error("Invalid action '{$action}'. Expected activate, suspend, or delete.");

            return self::FAILURE;
        }

        $campaignDomain = CampaignDomain::forDomain($normalized)->first();
        if ($campaignDomain === null) {
            $this->error("Custom domain '{$normalized}' was not found.");

            return self::FAILURE;
        }

        if ($action === 'activate') {
            $service->activate($campaignDomain);
            $this->info("Activated custom domain '{$normalized}'.");
        } elseif ($action === 'suspend') {
            $service->suspend($campaignDomain);
            $this->info("Suspended custom domain '{$normalized}'.");
        } else {
            $campaignDomain->delete();
            $this->info("Deleted custom domain '{$normalized}'.");
        }

        return self::SUCCESS;
    }
}
