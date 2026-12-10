<?php

namespace App\Providers;

use App\Facades\CampaignLocalization;
use App\Services\Mentions\MentionEditorRenderer;
use App\Services\Mentions\MentionRenderer;
use App\Services\Mentions\MentionRepository;
use App\Services\MentionsService;
use App\Services\TOC\TocSlugify;
use Illuminate\Support\ServiceProvider;
use TOC\MarkupFixer;

class MentionsServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(MentionsService::class, function () {
            $repository = new MentionRepository;
            $service = new MentionsService(
                new MarkupFixer(null, new TocSlugify),
                $repository,
                new MentionRenderer($repository),
                new MentionEditorRenderer($repository),
            );
            if (CampaignLocalization::hasCampaign()) {
                $service->campaign(CampaignLocalization::getCampaign());
            }

            return $service;
        });

        $this->app->alias(MentionsService::class, 'mentions');
    }
}
