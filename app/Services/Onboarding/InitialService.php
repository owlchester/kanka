<?php

namespace App\Services\Onboarding;

use App\Enums\EntityTypeCode;
use App\Enums\Widget;
use App\Facades\CampaignCache;
use App\Facades\UserLogger;
use App\Models\CampaignDashboardWidget;
use App\Models\CampaignEvent;
use App\Models\CampaignPermission;
use App\Models\CampaignRole;
use App\Models\CampaignSetting;
use App\Models\EntityType;
use App\Services\Entity\StandardEntityCreationService;
use App\Traits\CampaignAware;
use App\Traits\RequestAware;
use App\Traits\UserAware;

class InitialService
{
    use CampaignAware;
    use RequestAware;
    use UserAware;

    public function save()
    {
        $this
            ->saveName()
            ->saveType();
    }

    public function skip(string $reason)
    {
        CampaignEvent::create([
            'campaign_id' => $this->campaign->id,
            'created_by' => $this->user->id,
            'event' => 'onboarding_dismissed',
            'metadata' => ['method' => $reason],
        ]);
        $this->log('skip');
    }

    protected function log(string $type): void
    {
        $ui = $this->campaign->settings;
        $ui['onboarding'] = $type;
        $this->campaign->update(['settings' => $ui]);
        UserLogger::user($this->user)->campaign(
            $this->campaign->id,
            'onboarding',
            $type,
        );
    }

    protected function saveName(): self
    {
        if (! $this->request->has('name')) {
            return $this;
        }

        $this->campaign->update([
            'name' => $this->request->get('name'),
        ]);

        if (! $this->campaign->wasChanged('name')) {
            return $this;
        }
        UserLogger::user($this->user)->campaign(
            $this->campaign->id,
            'onboarding',
            'rename'
        );

        return $this;
    }

    protected function saveType(): self
    {

        if (! $this->request->filled('type')) {
            return $this;
        }

        return $this->applyIntent($this->request->get('type'));
    }

    public function applyIntent(string $type): self
    {
        $this->log($type);
        CampaignEvent::create([
            'campaign_id' => $this->campaign->id,
            'created_by' => $this->user->id,
            'event' => 'onboarding_completed',
            'metadata' => ['choice' => $type],
        ]);

        if ($type == 'worldbuilding') {
            $this->worldbuilding();
        } elseif ($type == 'campaign') {
            $this->ttrpg();
        } elseif ($type === 'story') {
            $this->story();
        }

        CampaignCache::campaign($this->campaign)->clear();

        return $this;
    }

    protected function worldbuilding(): void
    {
        /** @var CampaignSetting $settings */
        $settings = $this->campaign->setting;
        $settings->quests = 0;
        $settings->dice_rolls = 0;
        $settings->abilities = 0;
        $settings->items = 0;
        $settings->save();

        $playerRole = $this->playerRole();
        $playerRole->update(['name' => __('dashboards/onboarding.roles.contributor')]);

        $entityTypes = EntityTypeCode::ids();
        foreach ($entityTypes as $entityType => $entityTypeId) {
            foreach ([CampaignPermission::ACTION_READ, CampaignPermission::ACTION_ADD] as $action) {
                CampaignPermission::create([
                    'campaign_role_id' => $playerRole->id,
                    'action' => $action,
                    'entity_type_id' => $entityTypeId,
                    'access' => true,
                ]);
            }
        }
        CampaignPermission::create([
            'campaign_role_id' => $playerRole->id,
            'action' => CampaignPermission::ACTION_GALLERY_UPLOAD,
            'access' => true,
        ]);
        CampaignPermission::create([
            'campaign_role_id' => $playerRole->id,
            'action' => CampaignPermission::ACTION_GALLERY_BROWSE,
            'access' => true,
        ]);

        $family = app(StandardEntityCreationService::class)
            ->campaign($this->campaign)
            ->entityType(EntityType::findOrFail(EntityTypeCode::Family->id()))
            ->create(['name' => __('starter.name', ['name' => __('dashboards/onboarding.families.varren.title')])]);
        $family->entity->update(['source' => 'onboarding']);
    }

    protected function ttrpg(): void
    {
        $settings = $this->campaign->setting;
        $settings->dice_rolls = 0;
        $settings->timelines = 0;
        $settings->races = 0;
        $settings->save();

        $tag = app(StandardEntityCreationService::class)
            ->campaign($this->campaign)
            ->entityType(EntityType::findOrFail(EntityTypeCode::Tag->id()))
            ->create(['name' => __('onboarding/tags.npcs')]);
        $tag->entity->update(['source' => 'onboarding']);

        // Give players some basic permissions to view/edit characters
        $playerRole = $this->playerRole();
        $permissions = [
            EntityTypeCode::Character->id() => [
                CampaignPermission::ACTION_READ,
                CampaignPermission::ACTION_ADD,
            ],
            EntityTypeCode::Location->id() => [
                CampaignPermission::ACTION_READ,
            ],
            EntityTypeCode::Family->id() => [
                CampaignPermission::ACTION_READ,
            ],
            EntityTypeCode::Quest->id() => [
                CampaignPermission::ACTION_READ,
            ],
            EntityTypeCode::Journal->id() => [
                CampaignPermission::ACTION_READ,
                CampaignPermission::ACTION_ADD,
            ],
        ];
        foreach ($permissions as $entityType => $actions) {
            foreach ($actions as $action) {
                CampaignPermission::create([
                    'campaign_role_id' => $playerRole->id,
                    'action' => $action,
                    'entity_type_id' => $entityType,
                    'access' => true,
                ]);
            }
        }
        CampaignPermission::create([
            'campaign_role_id' => $playerRole->id,
            'action' => CampaignPermission::ACTION_GALLERY_UPLOAD,
            'access' => true,
        ]);

        CampaignDashboardWidget::create([
            'campaign_id' => $this->campaign->id,
            'config' => [
                'filters' => 'status=0',
                'text' => __('dashboards/onboarding.widgets.active-quests'),
            ],
            'position' => 3,
            'widget' => Widget::Recent,
            'entity_type_id' => EntityTypeCode::Quest->id(),
        ]);

        $quest = app(StandardEntityCreationService::class)
            ->campaign($this->campaign)
            ->entityType(EntityType::findOrFail(EntityTypeCode::Quest->id()))
            ->create(['name' => __('starter.name', ['name' => __('dashboards/onboarding.quests.crown.title')])]);
        $quest->entity->update(['source' => 'onboarding']);

    }

    protected function story(): void
    {
        $settings = $this->campaign->setting;
        $settings->quests = 0;
        $settings->dice_rolls = 0;
        $settings->abilities = 0;
        $settings->calendars = 0;
        $settings->save();

        $playerRole = $this->playerRole();
        $playerRole->update(['name' => __('dashboards/onboarding.roles.co-writer')]);
    }

    protected function playerRole(): CampaignRole
    {
        return $this->campaign->roles()->where('is_admin', 0)->where('is_public', 0)->first();
    }
}
