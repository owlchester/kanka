<?php

namespace App\Models;

use Illuminate\Support\Arr;
use Stevebauman\Purify\Facades\Purify;

/**
 * Trait UserSetting
 *
 * @property bool|int $mail_release
 * @property string $patreon_email
 * @property string $newEntityWorkflow
 * @property string $campaignSwitcherOrderBy
 * @property string $marketplaceName
 * @property bool $advancedMentions
 * @property bool $defaultNested
 */
trait UserSetting
{
    public function getPatreonEmailAttribute()
    {
        return Arr::get($this->settings, 'patreon_email', '');
    }

    public function getEditorAttribute()
    {
        return Arr::get($this->settings, 'editor');
    }

    public function getEntryFormLayoutAttribute(): string
    {
        return Arr::get($this->settings, 'entry_form_layout') === 'modern' ? 'modern' : 'legacy';
    }

    /**
     * @param  string|null  $value
     */
    public function setNewEntityWorkflowAttribute($value)
    {
        $this->setSettingsOption('new_entity_workflow', $value);
    }

    public function getNewEntityWorkflowAttribute()
    {
        return Arr::get($this->settings, 'new_entity_workflow');
    }

    public function getEntityExploreAttribute()
    {
        return Arr::get($this->settings, 'entity_explore');
    }

    /**
     * @param  string|null  $value
     */
    public function setCampaignSwitcherOrderByAttribute($value)
    {
        $this->setSettingsOption('campaign_switcher_order_by', $value);
    }

    public function getCampaignSwitcherOrderByAttribute()
    {
        return Arr::get($this->settings, 'campaign_switcher_order_by');
    }

    /**
     * @param  string|null  $value
     */
    public function setAdvancedMentionsAttribute($value)
    {
        $this->setSettingsOption('advanced_mentions', $value);
    }

    public function getAdvancedMentionsAttribute()
    {
        return Arr::get($this->settings, 'advanced_mentions', false);
    }

    /**
     * @param  string|null  $value
     */
    public function setMailReleaseAttribute($value)
    {
        $this->setSettingsOption('mail_release', $value);
    }

    public function getMailReleaseAttribute()
    {
        return Arr::get($this->settings, 'mail_release', false);
    }

    /**
     * @param  string|null  $key
     * @param  string|null  $value
     */
    protected function setSettingsOption($key, $value)
    {
        $settings = $this->settings;
        $settings[$key] = $value;
        $this->settings = $settings;
    }

    /**
     * Save the user settings into the array mutator
     */
    public function saveSettings(array $data): self
    {
        $settings = $this->settings;
        // Flatten if provided
        if (isset($data['settings']) && is_array($data['settings'])) {
            $data = $data['settings'];
        }
        foreach ($data as $key => $value) {
            if (empty($value) && isset($settings[$key])) {
                unset($settings[$key]);
            } elseif (! empty($value)) {
                $settings[$key] = Purify::clean($value);
            }
        }

        $this->settings = $settings;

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

        if (array_key_exists('hide_subscription', $data)) {
            if (! empty($data['hide_subscription'])) {
                $profile['hide_subscription'] = true;
            } else {
                unset($profile['hide_subscription']);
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
        return (bool) Arr::get($this->settings, 'advanced_mentions', false);
    }

    public function hasCurrency(): bool
    {
        return ! empty($this->billingInfo?->currency);
    }

    public function currency(): string
    {
        return $this->billingInfo?->currency ?: 'usd';
    }

    public function getPaginationAttribute(): ?int
    {
        return (int) Arr::get($this->settings, 'pagination');
    }

    public function getDateformatAttribute(): ?string
    {
        return Arr::get($this->settings, 'date_format');
    }

    /**
     * Determine if a user is subsribed to the newsletter
     */
    public function hasNewsletter(): bool
    {
        return ! empty($this->mail_release);
    }

    /**
     * Determine if a user has the old booster nomenclature
     */
    public function hasLegacyBoosterNomenclature(): bool
    {
        if (! app()->isProduction() && request()->get('_legacy') == 1) {
            return true;
        }

        return Arr::get($this->settings, 'grandfathered_boost') === 1;
    }
}
