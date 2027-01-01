<?php

namespace App\Models;

use Illuminate\Support\Arr;
use Stevebauman\Purify\Facades\Purify;

/**
 * Trait UserSetting
 *
 * @property bool|int $mail_release
 * @property string $patreon_email
 * @property ?string $newEntityWorkflow
 * @property ?string $campaignSwitcherOrderBy
 * @property bool $advancedMentions
 */
trait UserSetting
{
    public function getPatreonEmailAttribute(): string
    {
        return $this->settings->patreonEmail ?? '';
    }

    public function getEditorAttribute(): ?string
    {
        return $this->settings->editor;
    }

    public function getEntryFormLayoutAttribute(): string
    {
        return $this->settings->entryFormLayout === 'modern' ? 'modern' : 'legacy';
    }

    /**
     * @param  string|null  $value
     */
    public function setNewEntityWorkflowAttribute($value): void
    {
        $this->settings->newEntityWorkflow = $value ?: null;
    }

    public function getNewEntityWorkflowAttribute(): ?string
    {
        return $this->settings->newEntityWorkflow;
    }

    /**
     * @param  string|null  $value
     */
    public function setCampaignSwitcherOrderByAttribute($value): void
    {
        $this->settings->campaignSwitcherOrderBy = $value ?: null;
    }

    public function getCampaignSwitcherOrderByAttribute(): ?string
    {
        return $this->settings->campaignSwitcherOrderBy;
    }

    /**
     * @param  bool|int|string|null  $value
     */
    public function setAdvancedMentionsAttribute($value): void
    {
        $this->settings->advancedMentions = ! empty($value);
    }

    public function getAdvancedMentionsAttribute(): bool
    {
        return $this->settings->advancedMentions;
    }

    /**
     * @param  bool|int|string|null  $value
     */
    public function setMailReleaseAttribute($value): void
    {
        $this->settings->mailRelease = ! empty($value);
    }

    public function getMailReleaseAttribute(): bool
    {
        return $this->settings->mailRelease;
    }

    /**
     * Save the user settings into the typed UserSettings cast
     */
    public function saveSettings(array $data): self
    {
        $this->settings->fill($data);

        return $this;
    }

    /**
     * Save public profile fields into the profile JSON column
     */
    public function saveProfile(array $data): self
    {
        $profile = is_array($this->profile) ? $this->profile : [];

        $textFields = ['marketplace_name', 'pronouns', 'link'];
        foreach ($textFields as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $value = $data[$field];
            if (empty($value)) {
                unset($profile[$field]);
            } elseif ($field === 'link') {
                $profile[$field] = Purify::config(['URI.AllowedSchemes' => ['https']])->clean($value);
            } else {
                $profile[$field] = Purify::clean($value);
            }
        }

        if (array_key_exists('bio', $data)) {
            $bio = is_scalar($data['bio']) ? trim((string) $data['bio']) : '';
            if ($bio === '') {
                unset($profile['bio']);
            } else {
                $profile['bio'] = $bio;
            }
        }

        foreach (['hide_subscription', 'show_activity'] as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }
            if (! empty($data[$field])) {
                $profile[$field] = true;
            } else {
                unset($profile[$field]);
            }
        }

        $this->profile = empty($profile) ? null : $profile;

        return $this;
    }

    /**
     * Save user's custom billing info
     */
    public function updateBillingInfo(?string $billing): self
    {
        $this->billingInfo()->updateOrCreate(
            ['user_id' => $this->id],
            ['invoice_details' => $billing !== '' ? $billing : null],
        );
        $this->unsetRelation('billingInfo');

        return $this;
    }

    /**
     * Save user's preferred billing currency
     */
    public function updateCurrency(string $currency): self
    {
        $this->billingInfo()->updateOrCreate(
            ['user_id' => $this->id],
            ['currency' => $currency],
        );
        $this->unsetRelation('billingInfo');

        return $this;
    }

    public function updateSettings($data): self
    {
        $fields = ['mail_release'];
        foreach ($fields as $field) {
            if (! Arr::has($data, $field)) {
                continue;
            }
            $this->$field = Arr::get($data, $field);
        }

        return $this;
    }

    /**
     * Get the user's public display name
     */
    public function displayName(): string
    {
        if (empty($this->profile['marketplace_name'])) {
            return (string) $this->name;
        }

        return (string) $this->profile['marketplace_name'];
    }

    /**
     * Determine if a user only wants advance mentions in their text editor
     */
    public function alwaysAdvancedMentions(): bool
    {
        return $this->settings->advancedMentions;
    }

    public function hasCurrency(): bool
    {
        return ! empty($this->billingInfo->currency);
    }

    public function currency(): string
    {
        return $this->billingInfo?->currency ?: 'usd';
    }

    public function getPaginationAttribute(): int
    {
        return $this->settings->pagination ?? 0;
    }

    public function getDateformatAttribute(): ?string
    {
        return $this->settings->dateFormat;
    }

    /**
     * Determine if a user is subsribed to the newsletter
     */
    public function hasNewsletter(): bool
    {
        return $this->settings->mailRelease;
    }

    /**
     * Determine if a user has the old booster nomenclature
     */
    public function hasLegacyBoosterNomenclature(): bool
    {
        if (! app()->isProduction() && request()->get('_legacy') == 1) {
            return true;
        }

        return $this->settings->grandfatheredBoost;
    }
}
