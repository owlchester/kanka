<?php

namespace App\Services\Campaign;

use App\Enums\EntityTypeCode;
use App\Facades\CampaignLocalization;
use App\Models\Campaign;
use App\Models\EntityType;
use InvalidArgumentException;

/**
 * Easily get access to a campaign's modules custom name and icon
 */
class ModuleService
{
    private ?Campaign $explicitCampaign = null;

    public function __construct(
        protected EntityTypeRegistry $registry,
    ) {}

    public function campaign(Campaign $campaign): self
    {
        $scoped = clone $this;
        $scoped->explicitCampaign = $campaign;

        return $scoped;
    }

    public function for(EntityTypeCode|EntityType|string|int $module): ResolvedModule
    {
        $campaign = $this->activeCampaign();

        if ($module instanceof EntityType) {
            $code = $module->isStandard() ? EntityTypeCode::tryFrom($module->code) : null;

            return new ResolvedModule($this, $campaign, $module->id, $code, $module);
        }

        if ($module instanceof EntityTypeCode) {
            return new ResolvedModule($this, $campaign, $this->registry->id($module), $module);
        }

        if (is_int($module)) {
            return new ResolvedModule($this, $campaign, $module, $this->registry->codeForId($module));
        }

        $code = EntityTypeCode::tryFromAny($module);
        if ($code === null) {
            throw new InvalidArgumentException('Invalid entity type id key ' . $module);
        }

        return new ResolvedModule($this, $campaign, $this->registry->id($code), $code);
    }

    protected function activeCampaign(): Campaign
    {
        return $this->explicitCampaign ?? CampaignLocalization::getCampaign();
    }

    public function defaultIcon(EntityType $entityType): string
    {
        return $this->formatDefaultIcon((string) $entityType->icon);
    }

    public function formatDefaultIcon(string $icon): string
    {
        if (config('fontawesome.pro_url') || config('fontawesome.kit')) {
            return 'fa-duotone ' . $icon;
        }

        return 'fa-regular ' . $icon;
    }
}
