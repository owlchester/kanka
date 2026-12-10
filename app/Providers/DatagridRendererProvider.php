<?php

namespace App\Providers;

use App\Facades\CampaignLocalization;
use App\Renderers\DatagridRenderer;
use Illuminate\Support\ServiceProvider;

class DatagridRendererProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->scoped(DatagridRenderer::class, function () {
            $service = new DatagridRenderer;
            if (CampaignLocalization::hasCampaign()) {
                $service->campaign(CampaignLocalization::getCampaign());
            }

            return $service;
        });

        $this->app->alias(DatagridRenderer::class, 'datagrid');
    }
}
