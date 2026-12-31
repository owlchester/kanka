<?php

namespace App\Services\Onboarding;

use App\Models\Campaign;
use App\Models\CampaignEvent;
use App\Models\Entity;
use App\Models\EntityType;
use App\Services\Entity\StandardEntityCreationService;
use App\Services\Gallery\UploadService;
use App\Traits\CampaignAware;
use App\Traits\UserAware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WriteFirstService
{
    use CampaignAware;
    use UserAware;

    public function firstEntry(): ?Entity
    {
        $state = $this->campaign->settings['onboarding_widget'] ?? [];
        $id = $state['first_entity_id'] ?? null;
        $childId = $state['entities'][0] ?? null;
        if (! $id && ! $childId) {
            return null;
        }

        $query = Entity::where('campaign_id', $this->campaign->id)
            ->whereNull('archived_at')
            ->where('source', 'onboarding_widget');
        if ($id) {
            return $query->find($id);
        }

        // The six-step widget stored child IDs, which overlap across modules.
        $type = ($state['intent'] ?? null) === 'worldbuilding' ? 'location' : 'character';

        return $query->where('entity_id', $childId)
            ->whereHas('entityType', fn ($query) => $query->where('code', $type))
            ->first();
    }

    public function create(EntityType $type, array $data): Entity
    {
        return DB::transaction(function () use ($type, $data) {
            $this->campaign = Campaign::lockForUpdate()->findOrFail($this->campaign->id);
            $intent = $data['intent'] ?? null;

            if ($intent) {
                if ($this->firstEntry()) {
                    throw ValidationException::withMessages([
                        'name' => __('dashboards/widgets/onboarding_widget.already_saved'),
                    ]);
                }
                if (empty($this->campaign->settings['onboarding'])) {
                    app(InitialService::class)->campaign($this->campaign)->user($this->user)->applyIntent($intent);
                }
            }

            $fields = ['name' => $data['name']];
            if (isset($data['entry_image'])) {
                $upload = app(UploadService::class)->campaign($this->campaign)->user($this->user);
                $upload->file($data['entry_image']);
                $fields['image_uuid'] = $upload->image()->id;
            }

            $entity = app(StandardEntityCreationService::class)
                ->campaign($this->campaign)->user($this->user)->entityType($type)
                ->create($fields)->entity;
            $entity->source = 'onboarding_widget';
            if (filled($data['entry'] ?? null)) {
                $entity->entry = '<p>' . nl2br(e($data['entry'])) . '</p>';
            }
            $entity->save();

            if ($intent) {
                $this->remember($entity, $intent);
            }

            return $entity;
        });
    }

    private function remember(Entity $entity, string $intent): void
    {
        $settings = $this->campaign->settings;
        $settings['onboarding_widget'] = [
            'step' => 3,
            'intent' => $intent,
            'entities' => [$entity->entity_id],
            'first_entity_id' => $entity->id,
            'dismissed' => false,
        ];
        $this->campaign->update(['settings' => $settings]);
        CampaignEvent::create([
            'campaign_id' => $this->campaign->id,
            'created_by' => $this->user->id,
            'event' => 'onboarding_widget_step_3',
            'metadata' => ['flow' => 'write_first', 'intent' => $intent],
        ]);
    }
}
