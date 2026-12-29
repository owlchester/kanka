<?php

namespace App\Enums;

use App\Models\Campaign;

enum UiFont: string
{
    case Default = 'default';
    case Fantasy = 'fantasy';
    case Chronicle = 'chronicle';
    case Scifi = 'scifi';
    case Typewriter = 'typewriter';

    public function campaignValue(): string
    {
        return $this === self::Default ? '' : $this->value;
    }

    public function label(): string
    {
        return __('campaigns.fonts.' . $this->value);
    }

    public function cssPath(): ?string
    {
        return $this === self::Default ? null : "resources/css/fonts/{$this->value}.css";
    }

    /**
     * @return list<string>
     */
    public static function nonDefaultValues(): array
    {
        $values = [];
        foreach (self::cases() as $font) {
            if ($font !== self::Default) {
                $values[] = $font->value;
            }
        }

        return $values;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $font) {
            $options[$font->campaignValue()] = $font->label();
        }

        return $options;
    }

    public static function fromInput(?string $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }

        return self::tryFrom($value);
    }

    public static function resolve(?Campaign $campaign = null, ?string $override = null): self
    {
        if ($override !== null && $override !== '') {
            $overrideFont = self::fromInput($override);
            if ($overrideFont !== null) {
                return $overrideFont;
            }
        }

        if ($campaign !== null && $campaign->boosted()) {
            $font = $campaign->ui_settings['font'] ?? null;
            if (is_string($font) && $font !== '') {
                return self::fromInput($font) ?? self::Default;
            }
        }

        return self::Default;
    }
}
