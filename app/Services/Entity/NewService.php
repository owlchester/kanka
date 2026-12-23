<?php

namespace App\Services\Entity;

use App\Enums\EntityTypeCode;
use App\Models\Entity;
use App\Models\EntityType;
use App\Models\Tag;
use App\Observers\PurifiableTrait;
use App\Traits\CampaignAware;
use App\Traits\EntityAware;
use App\Traits\EntityTypeAware;
use App\Traits\UserAware;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class NewService
{
    use CampaignAware;
    use EntityAware;
    use EntityTypeAware;
    use PurifiableTrait;
    use UserAware;

    protected array $tags;

    protected Collection $available;

    /**
     * Get a list of available entity types the user can create
     *
     * @return Collection|EntityType[]
     */
    public function available(): Collection|array
    {
        if (isset($this->available)) {
            return $this->available;
        }
        $this->available = new Collection;

        if (! isset($this->user)) {
            return $this->available;
        }

        $excludedTypes = [
            EntityTypeCode::Bookmark->id(),
            EntityTypeCode::AttributeTemplate->id(),
        ];

        foreach ($this->campaign->getEntityTypes() as $entityType) {
            // Skip disabled modules
            if ($entityType->isCustom() && ! $entityType->isEnabled()) {
                continue;
            }
            if (
                $entityType->isStandard() &&
                ! $this->campaign->enabled($entityType)
            ) {
                continue;
            }
            if (in_array($entityType->id, $excludedTypes)) {
                continue;
            }
            // Check permission
            if (! $this->user->can('create', [$entityType, $this->campaign])) {
                continue;
            }
            $this->available->add($entityType);
        }

        return $this->available;
    }

    public function create(string $name): Entity
    {
        $name = Str::replace(['&lt;', '&gt;'], ['<', '>'], $name);
        if ($this->entityType->isCustom()) {
            $this->entity = new Entity;
            $this->entity->campaign_id = $this->campaign->id;
            $this->entity->type_id = $this->entityType->id;
            $this->entity->name = $this->purify(mb_trim(strip_tags($name)));
            $this->entity->is_private = $this->private();
            $this->entity->save();
            app(CreatorPermissionService::class)
                ->entity($this->entity)
                ->user($this->user ?? auth()->user())
                ->grant();
        } else {
            $this->entity = app(StandardEntityCreationService::class)
                ->campaign($this->campaign)
                ->entityType($this->entityType)
                ->create([
                    'name' => $this->purify(mb_trim(strip_tags($name))),
                    'is_private' => $this->private(),
                ])
                ->entity;
        }

        if ($this->entity->isTag()) {
            return $this->entity;
        }
        // Apply auto tags to the entity
        $allTags = $this->autoTags();
        $this->entity->tags()->attach($allTags);

        return $this->entity;
    }

    protected function private(): bool
    {
        return (bool) ($this->user->can('admin', $this->campaign) &&
            $this->campaign->entity_visibility);
    }

    public function autoTags(): array
    {
        if (isset($this->tags)) {
            return $this->tags;
        }
        $this->tags = [];
        $tags = Tag::autoApplied()->has('entity')->get();
        foreach ($tags as $tag) {
            $this->tags[] = $tag->id;
        }

        return $this->tags;
    }
}
