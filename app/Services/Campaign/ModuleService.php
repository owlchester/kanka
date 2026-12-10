<?php

namespace App\Services\Campaign;

use App\Enums\EntityTypeCode;
use App\Facades\CampaignLocalization;
use App\Models\Campaign;
use App\Models\EntityType;
use Exception;
use InvalidArgumentException;

/**
 * Easily get access to a campaign's modules custom name and icon
 */
class ModuleService
{
    private ?Campaign $explicitCampaign = null;

    protected array $cache = [];

    protected bool $fallback = false;

    public function __construct(
        protected EntityTypeRegistry $registry,
    ) {}

    public function campaign(Campaign $campaign): self
    {
        $scoped = clone $this;
        $scoped->explicitCampaign = $campaign;

        return $scoped;
    }

    public function fallback(): self
    {
        $scoped = clone $this;
        $scoped->fallback = true;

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

    public function singular(string|int $key, ?string $fallback = null): ?string
    {
        $id = $this->id($key);
        $campaign = $this->activeCampaign();
        if ($campaign->hasModuleName($id)) {
            return $campaign->moduleName($id);
        }

        return $fallback;
    }

    public function plural(string|int $key, ?string $fallback = null): ?string
    {
        $id = $this->id($key);
        $campaign = $this->activeCampaign();
        if ($campaign->hasModuleName($id, true)) {
            return $campaign->moduleName($id, true);
        }
        if (empty($fallback) && $this->fallback) {
            return $this->pluralFallback($id);
        }

        if (is_array(__($fallback))) {
            return $this->pluralFallback($id);
        }

        return __($fallback);
    }

    public function icon(string|int $key, ?string $fallback = null): ?string
    {
        $id = $this->id($key);
        $campaign = $this->activeCampaign();
        if ($campaign->hasModuleIcon($id)) {
            return $campaign->moduleIcon($id);
        }

        return $fallback;
    }

    public function duoIcon(EntityType $entityType): string
    {
        $campaign = $this->activeCampaign();
        if ($campaign->hasModuleIcon($entityType->id)) {
            return $campaign->moduleIcon($entityType->id);
        }

        return $this->defaultIcon($entityType);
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

    /**
     * From a string or id, figure out the entity type number
     */
    protected function id(mixed $key): int
    {
        if (is_int($key)) {
            return $key;
        }

        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }

        $id = $this->registry->tryId((string) $key);
        if ($id === null) {
            throw new Exception('Invalid entity type id key ' . $key);
        }

        return $this->cache[$key] = $id;
    }

    protected function pluralFallback(int $key): string
    {
        $code = $this->registry->codeForId($key);
        if ($code === null) {
            return '';
        }

        return (string) __($code->pluralKey());
    }
}
