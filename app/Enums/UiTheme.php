<?php

namespace App\Enums;

use App\Models\Campaign;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

enum UiTheme: string
{
    case Light = 'light';
    case Parchment = 'parchment';
    case Slate = 'slate';
    case Dark = 'dark';
    case Forest = 'forest';
    case Midnight = 'midnight';

    public const CACHE_KEY = 'themes.id_name_map';

    public function userValue(): string
    {
        return $this === self::Light ? '' : $this->value;
    }

    public function dbName(): string
    {
        return $this === self::Light ? 'default' : $this->value;
    }

    public function queryValue(): string
    {
        return $this === self::Light ? 'base' : $this->value;
    }

    public function colorScheme(): string
    {
        return match ($this) {
            self::Light, self::Parchment => 'light',
            self::Slate, self::Dark, self::Forest, self::Midnight => 'dark',
        };
    }

    public function label(): string
    {
        return __('profiles.theme.themes.' . $this->dbName());
    }

    public function cssPath(): string
    {
        return "resources/css/themes/{$this->value}.css";
    }

    /**
     * @return array{bg: string, sidebar: string, card: string, border: string, primary: string, accent: string, text: string}
     */
    public function preview(): array
    {
        return match ($this) {
            self::Light => [
                'bg' => '#f6f6f6',
                'sidebar' => '#ffffff',
                'card' => '#ffffff',
                'border' => '#e2e4e9',
                'primary' => '#185aa5',
                'accent' => '#dea830',
                'text' => '#181a2b',
            ],
            self::Parchment => [
                'bg' => '#f3efe6',
                'sidebar' => '#faf8f2',
                'card' => '#faf8f2',
                'border' => '#ded7c8',
                'primary' => '#913e27',
                'accent' => '#c58b20',
                'text' => '#392f23',
            ],
            self::Slate => [
                'bg' => '#1f242d',
                'sidebar' => '#262c36',
                'card' => '#262c36',
                'border' => '#333b48',
                'primary' => '#5fa5f3',
                'accent' => '#2bb5a3',
                'text' => '#d4dbe4',
            ],
            self::Dark => [
                'bg' => '#1e1e2e',
                'sidebar' => '#181825',
                'card' => '#181825',
                'border' => '#313244',
                'primary' => '#cba6f7',
                'accent' => '#1fb8a6',
                'text' => '#cdd6f4',
            ],
            self::Forest => [
                'bg' => '#16211c',
                'sidebar' => '#1d2a24',
                'card' => '#1d2a24',
                'border' => '#2c3e35',
                'primary' => '#5ec98f',
                'accent' => '#e6b143',
                'text' => '#d3dfd7',
            ],
            self::Midnight => [
                'bg' => '#070a12',
                'sidebar' => '#0a111a',
                'card' => '#0a111a',
                'border' => '#1e293b',
                'primary' => '#38bdf8',
                'accent' => '#1fb8a6',
                'text' => '#c8cad0',
            ],
        };
    }

    /**
     * @return list<string>
     */
    public static function nonDefaultValues(): array
    {
        $values = [];
        foreach (self::cases() as $theme) {
            if ($theme !== self::Light) {
                $values[] = $theme->value;
            }
        }

        return $values;
    }

    /**
     * @return list<string>
     */
    public static function dbNames(): array
    {
        return array_map(
            static fn (self $theme): string => $theme->dbName(),
            self::cases(),
        );
    }

    public static function fromInput(?string $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ($value) {
            'base', 'default' => self::Light,
            default => self::tryFrom($value),
        };
    }

    public static function resolve(?Campaign $campaign = null, ?User $user = null, ?string $override = null): self
    {
        if ($override !== null && $override !== '') {
            $overrideTheme = self::fromInput($override);
            if ($overrideTheme !== null) {
                return $overrideTheme;
            }
        }

        if ($campaign !== null && $campaign->boosted() && ! empty($campaign->theme_id)) {
            $loadedTheme = $campaign->relationLoaded('theme') ? $campaign->getRelation('theme') : null;
            $themeName = $loadedTheme instanceof Theme
                ? $loadedTheme->name
                : self::nameForId((int) $campaign->theme_id);

            return self::fromInput($themeName) ?? self::Light;
        }

        if ($user !== null && ! empty($user->theme)) {
            return self::fromInput($user->theme) ?? self::Light;
        }

        return self::Light;
    }

    protected static function nameForId(int $themeId): ?string
    {
        /** @var array<int, string> $map */
        $map = Cache::remember(
            self::CACHE_KEY,
            now()->addDay(),
            static fn (): array => Theme::query()->pluck('name', 'id')->all(),
        );

        if (isset($map[$themeId])) {
            return $map[$themeId];
        }

        $name = Theme::query()->whereKey($themeId)->value('name');
        if (is_string($name)) {
            Cache::forget(self::CACHE_KEY);

            return $name;
        }

        return null;
    }
}
