<?php

namespace App\ValueObjects;

use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use JsonSerializable;
use Stevebauman\Purify\Facades\Purify;

/**
 * @implements Arrayable<string, mixed>
 */
class UserSettings implements Arrayable, Castable, JsonSerializable
{
    /**
     * Explicit allowlist of keys stored in users.settings.
     *
     * @var list<string>
     */
    public const array ALLOWED_KEYS = [
        'editor',
        'entry_form_layout',
        'advanced_mentions',
        'date_format',
        'campaign_switcher_order_by',
        'new_entity_workflow',
        'pagination',
        'mail_release',
        'grandfathered_boost',
        'patreon_email',
        'patreon_fullname',
        'patreon_name',
        'patreon_id',
    ];

    public function __construct(
        public ?string $editor = null,
        public ?string $entryFormLayout = null,
        public bool $advancedMentions = false,
        public ?string $dateFormat = null,
        public ?string $campaignSwitcherOrderBy = null,
        public ?string $newEntityWorkflow = null,
        public ?int $pagination = null,
        public bool $mailRelease = false,
        public bool $grandfatheredBoost = false,
        public ?string $patreonEmail = null,
        public ?string $patreonFullname = null,
        public ?string $patreonName = null,
        public ?string $patreonId = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return (new self)->fill($data, purify: false);
    }

    /**
     * Update known settings keys from an associative array.
     *
     * @param  array<string, mixed>  $data
     */
    public function fill(array $data, bool $purify = true): self
    {
        if (isset($data['settings']) && is_array($data['settings'])) {
            $data = $data['settings'];
        }

        if (array_key_exists('editor', $data)) {
            $this->editor = self::cleanString($data['editor'], $purify);
        }
        if (array_key_exists('entry_form_layout', $data)) {
            $this->entryFormLayout = self::cleanString($data['entry_form_layout'], $purify);
        }
        if (array_key_exists('advanced_mentions', $data)) {
            $this->advancedMentions = ! empty($data['advanced_mentions']);
        }
        if (array_key_exists('date_format', $data)) {
            $this->dateFormat = self::cleanString($data['date_format'], $purify);
        }
        if (array_key_exists('campaign_switcher_order_by', $data)) {
            $this->campaignSwitcherOrderBy = self::cleanString($data['campaign_switcher_order_by'], $purify);
        }
        if (array_key_exists('new_entity_workflow', $data)) {
            $this->newEntityWorkflow = self::cleanString($data['new_entity_workflow'], $purify);
        }
        if (array_key_exists('pagination', $data)) {
            $this->pagination = is_numeric($data['pagination']) && (int) $data['pagination'] > 0
                ? (int) $data['pagination']
                : null;
        }
        if (array_key_exists('mail_release', $data)) {
            $this->mailRelease = ! empty($data['mail_release']);
        }
        if (array_key_exists('grandfathered_boost', $data)) {
            $this->grandfatheredBoost = ! empty($data['grandfathered_boost']);
        }
        if (array_key_exists('patreon_email', $data)) {
            $this->patreonEmail = self::cleanString($data['patreon_email'], $purify);
        }
        if (array_key_exists('patreon_fullname', $data)) {
            $this->patreonFullname = self::cleanString($data['patreon_fullname'], $purify);
        }
        if (array_key_exists('patreon_name', $data)) {
            $this->patreonName = self::cleanString($data['patreon_name'], $purify);
        }
        if (array_key_exists('patreon_id', $data)) {
            $this->patreonId = self::cleanString($data['patreon_id'], $purify);
        }

        return $this;
    }

    public function clearPatreon(): self
    {
        $this->patreonEmail = null;
        $this->patreonFullname = null;
        $this->patreonName = null;
        $this->patreonId = null;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [];

        if ($this->editor !== null) {
            $data['editor'] = $this->editor;
        }
        if ($this->entryFormLayout !== null) {
            $data['entry_form_layout'] = $this->entryFormLayout;
        }
        if ($this->advancedMentions) {
            $data['advanced_mentions'] = true;
        }
        if ($this->dateFormat !== null) {
            $data['date_format'] = $this->dateFormat;
        }
        if ($this->campaignSwitcherOrderBy !== null) {
            $data['campaign_switcher_order_by'] = $this->campaignSwitcherOrderBy;
        }
        if ($this->newEntityWorkflow !== null) {
            $data['new_entity_workflow'] = $this->newEntityWorkflow;
        }
        if ($this->pagination !== null) {
            $data['pagination'] = $this->pagination;
        }
        if ($this->mailRelease) {
            $data['mail_release'] = 1;
        }
        if ($this->grandfatheredBoost) {
            $data['grandfathered_boost'] = 1;
        }
        if ($this->patreonEmail !== null) {
            $data['patreon_email'] = $this->patreonEmail;
        }
        if ($this->patreonFullname !== null) {
            $data['patreon_fullname'] = $this->patreonFullname;
        }
        if ($this->patreonName !== null) {
            $data['patreon_name'] = $this->patreonName;
        }
        if ($this->patreonId !== null) {
            $data['patreon_id'] = $this->patreonId;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return CastsAttributes<self, self|array<string, mixed>|null>
     */
    public static function castUsing(array $arguments): CastsAttributes
    {
        return new class implements CastsAttributes
        {
            public function get(Model $model, string $key, mixed $value, array $attributes): UserSettings
            {
                if ($value instanceof UserSettings) {
                    return $value;
                }

                if (is_string($value) && $value !== '') {
                    $decoded = json_decode($value, true);
                    if (is_array($decoded)) {
                        return UserSettings::fromArray($decoded);
                    }
                }

                if (is_array($value)) {
                    return UserSettings::fromArray($value);
                }

                return new UserSettings;
            }

            public function set(Model $model, string $key, mixed $value, array $attributes): ?string
            {
                if ($value === null) {
                    return null;
                }

                $settings = $value instanceof UserSettings
                    ? $value
                    : (is_array($value) ? UserSettings::fromArray($value) : new UserSettings);

                $encoded = $settings->toArray();

                return empty($encoded) ? null : json_encode($encoded);
            }
        };
    }

    private static function cleanString(mixed $value, bool $purify): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $string = trim((string) $value);
        if ($string === '') {
            return null;
        }

        return $purify ? Purify::clean($string) : $string;
    }
}
