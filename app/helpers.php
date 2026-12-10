<?php

use App\Enums\EntityTypeCode;
use App\Facades\Module;
use App\Models\Campaign;
use App\Models\EntityType;
use App\Services\Campaign\ResolvedModule;

if (! function_exists('module')) {
    function module(EntityTypeCode|EntityType|string|int $module, ?Campaign $campaign = null): ResolvedModule
    {
        if ($campaign !== null) {
            return Module::campaign($campaign)->for($module);
        }

        return Module::for($module);
    }
}
