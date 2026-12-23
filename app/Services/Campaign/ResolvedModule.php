<?php

namespace App\Services\Campaign;

use App\Enums\EntityTypeCode;
use App\Models\Campaign;
use App\Models\EntityType;

/**
 * Immutable handle for resolving a campaign module's labels, icon, and identity.
 */
readonly class ResolvedModule
{
    public function __construct(
        private ModuleService $service,
        private Campaign $campaign,
        private int $id,
        private ?EntityTypeCode $code,
        private ?EntityType $entityType = null,
    ) {}

    public function id(): int
    {
        return $this->id;
    }

    public function code(): ?EntityTypeCode
    {
        return $this->code;
    }

    public function entityType(): EntityType
    {
        if ($this->entityType !== null) {
            return $this->entityType;
        }

        if ($this->code !== null) {
            return $this->code->entityType();
        }

        return EntityType::findOrFail($this->id);
    }

    public function customSingular(): ?string
    {
        return $this->campaign->hasModuleName($this->id)
            ? $this->campaign->moduleName($this->id)
            : null;
    }

    public function customPlural(): ?string
    {
        return $this->campaign->hasModuleName($this->id, true)
            ? $this->campaign->moduleName($this->id, true)
            : null;
    }

    public function customIcon(): ?string
    {
        return $this->campaign->hasModuleIcon($this->id)
            ? $this->campaign->moduleIcon($this->id)
            : null;
    }

    public function singular(?string $fallback = null): string
    {
        if ($this->entityType !== null && ! empty($this->entityType->singular)) {
            return $this->entityType->singular;
        }

        $custom = $this->customSingular();
        if ($custom !== null) {
            return $custom;
        }

        if ($fallback !== null) {
            return $fallback;
        }

        if ($this->code !== null) {
            return (string) __($this->code->singularKey());
        }

        $entityType = $this->entityType();

        return ! empty($entityType->singular)
            ? $entityType->singular
            : (string) __('entities.' . $entityType->code);
    }

    public function plural(?string $fallback = null): string
    {
        if ($this->entityType !== null && ! empty($this->entityType->plural)) {
            return $this->entityType->plural;
        }

        $custom = $this->customPlural();
        if ($custom !== null) {
            return $custom;
        }

        if ($fallback !== null) {
            return $fallback;
        }

        if ($this->code !== null) {
            return (string) __($this->code->pluralKey());
        }

        $entityType = $this->entityType();

        return ! empty($entityType->plural)
            ? $entityType->plural
            : (string) __($entityType->defaultPluralKey());
    }

    public function icon(?string $fallback = null): string
    {
        if ($this->entityType !== null && ! empty($this->entityType->campaign_id) && ! empty($this->entityType->icon)) {
            return $this->entityType->icon;
        }

        $custom = $this->customIcon();
        if ($custom !== null) {
            return $custom;
        }

        if ($fallback !== null) {
            return $fallback;
        }

        $rawIcon = $this->entityType?->icon;
        if ($rawIcon === null && $this->code !== null) {
            $rawIcon = app(EntityTypeRegistry::class)->iconForCode($this->code);
        }
        if ($rawIcon === null) {
            $rawIcon = $this->entityType()->icon;
        }

        return $this->service->formatDefaultIcon((string) $rawIcon);
    }
}
