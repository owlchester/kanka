<?php

namespace App\Console\Commands\Campaigns;

use App\Services\Campaign\CustomDomainService;
use Illuminate\Console\Command;

class ExpireCustomDomainGracePeriods extends Command
{
    /**
     * @var string
     */
    protected $signature = 'campaigns:expire-custom-domains';

    /**
     * @var string
     */
    protected $description = 'Suspend active custom domains whose grace period has expired';

    public function handle(CustomDomainService $service): int
    {
        $suspended = $service->expireGracePeriods();

        $this->info("Suspended {$suspended} expired custom domain(s).");

        return self::SUCCESS;
    }
}
