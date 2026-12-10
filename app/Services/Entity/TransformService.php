<?php

namespace App\Services\Entity;

use App\Enums\EntityTypeCode;
use App\Facades\EntityLogger;
use App\Models\CategoryStatus;
use App\Models\Character;
use App\Models\Entity;
use App\Models\EntityType;
use App\Models\Map;
use App\Models\MiscModel;
use App\Models\OrganisationMember;
use App\Models\Post;
use App\Models\Quest;
use App\Models\Timeline;
use App\Services\CategoryStatusService;
use App\Traits\CampaignAware;
use App\Traits\EntityAware;
use App\Traits\EntityTypeAware;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransformService
{
    use CampaignAware;
    use EntityAware;
    use EntityTypeAware;

    protected MiscModel $child;

    protected MiscModel|Entity $new;

    protected array $fillable;

    public function child(MiscModel $child): self
    {
        $this->child = $child;
        $this->entity = $child->entity;

        return $this;
    }

    public function confirm(): array
    {
        $confirm = [];
        $child = $this->entity->child;
        if ($child instanceof Timeline) {
            $eras = $child->eras()->count();
            if ($eras > 0) {
                $confirm['timelines.fields.eras'] = $eras;
            }
            $elements = $child->elements()->count();
            if ($elements > 0) {
                $confirm['quests.show.tabs.elements'] = $elements;
            }
        } elseif ($child instanceof Map) {
            $layers = $child->layers()->count();
            if ($layers > 0) {
                $confirm['maps.fields.layers'] = $layers;
            }
            $groups = $child->groups()->count();
            if ($groups > 0) {
                $confirm['maps.fields.groups'] = $groups;
            }
            $markers = $child->markers()->count();
            if ($markers > 0) {
                $confirm['maps.fields.markers'] = $markers;
            }
        } elseif ($child instanceof Quest) {
            $elements = $child->elements()->count();
            if ($elements > 0) {
                $confirm['quests.show.tabs.elements'] = $elements;
            }
        }

        return $confirm;
    }

    public function transform(): Entity
    {
        return DB::transaction(function (): Entity {
            if ($this->entityType->isCustom()) {
                app(CategoryStatusService::class)->authorizeCategory($this->entity->campaign, $this->entityType);
                EntityType::whereKey($this->entityType->id)->lockForUpdate()->firstOrFail();
            }

            return $this->performTransform();
        });
    }

    protected function performTransform(): Entity
    {
        // Custom to custom, just update the type_id
        if ($this->entity->entityType->isCustom() && $this->entityType->isCustom()) {
            $this->orphanChildren();
            $this->entity->type_id = $this->entityType->id;
            $this->entity->parent_id = null;
            $this->entity->status_id = $this->defaultStatusId();
            $this->entity->save();

            return $this->entity;
        }

        // Custom to child
        if ($this->entity->entityType->isCustom() && $this->entityType->isStandard()) {
            return $this->specialToMisc();
        } elseif ($this->entity->entityType->isStandard() && $this->entityType->isCustom()) {
            return $this->miscToSpecial();
        }

        if (empty($this->child) && $this->entity->hasChild()) {
            $this->child = $this->entity->child;
        }

        $this->new = $this->entityType->getMiscClass();

        $this
            ->attributes()
            ->location()
            ->removePosts();

        // Finally, we can save. Should be all good.
        $this->new->campaign_id = $this->entity->campaign_id;
        $this->new->saveQuietly();

        $this
            ->members()
            ->locations();

        $this->finish();

        return $this->entity;
    }

    protected function location(): self
    {
        // Copy location_id if the new model supports it
        if (in_array('location_id', $this->fillable) && empty($this->new->location_id) && ! empty($this->child->location_id)) {
            // @phpstan-ignore-next-line
            $this->new->location_id = $this->child->location_id;
        }

        $raceID = EntityTypeCode::Race->id();
        $creatureID = EntityTypeCode::Creature->id();
        $organisationID = EntityTypeCode::Organisation->id();
        $characterID = EntityTypeCode::Character->id();
        $familyID = EntityTypeCode::Family->id();
        $eventID = EntityTypeCode::Event->id();
        $questID = EntityTypeCode::Quest->id();
        $journalID = EntityTypeCode::Journal->id();
        $itemID = EntityTypeCode::Item->id();
        $entityLocations = [$raceID, $creatureID, $organisationID, $characterID, $familyID, $eventID, $questID, $journalID, $itemID];

        // If moving from a multi-location to single location
        if (in_array($this->child->entityTypeId(), $entityLocations) && ! in_array($this->new->entityTypeId(), $entityLocations) && $this->entity->locations->isNotEmpty()) {
            if (in_array('location_id', $this->fillable)) {
                // @phpstan-ignore-next-line
                $this->new->location_id = $this->entity->locations->first()->id;
            } elseif (in_array('location_id', $this->fillable)) {
                // @phpstan-ignore-next-line
                $this->new->setParentId($this->child->locations()->first()->id);
            }
        }

        return $this;
    }

    /**
     * For entities with multiple locations, they can sometimes be moved around
     */
    protected function locations(): self
    {
        $raceID = EntityTypeCode::Race->id();
        $creatureID = EntityTypeCode::Creature->id();
        $organisationID = EntityTypeCode::Organisation->id();
        $characterID = EntityTypeCode::Character->id();
        $familyID = EntityTypeCode::Family->id();
        $eventID = EntityTypeCode::Event->id();
        $questID = EntityTypeCode::Quest->id();
        $journalID = EntityTypeCode::Journal->id();
        $itemID = EntityTypeCode::Item->id();
        $entityLocations = [$raceID, $creatureID, $organisationID, $characterID, $familyID, $eventID, $questID, $journalID, $itemID];

        // If the entity is switched from one location to entity locations
        if (! in_array($this->child->entityTypeId(), $entityLocations) && in_array($this->new->entityTypeId(), $entityLocations)) {
            // If the
            if (in_array('location_id', $this->child->getFillable()) && ! empty($this->child->location_id)) {
                $this->entity->locations()->sync([$this->child->location_id]);
            }

            return $this;
        }

        if (
            ! in_array($this->child->entityTypeId(), $entityLocations) ||
            ! in_array($this->new->entityTypeId(), $entityLocations)
        ) {
            if ($this->child->entityTypeId() === EntityTypeCode::Item->id() && ! in_array($this->new->entityTypeId(), $entityLocations)) {
                $this->entity->locations()->sync([]);
            }
            if (property_exists($this->child, 'locations')) {
                // @phpstan-ignore-next-line
                $this->child->locations()->sync([]);
            }

            return $this;
        }

        if (property_exists($this->child, 'locations')) {
            foreach ($this->child->locations as $loc) {
                $this->new->locations()->attach($loc->id);
            }
        }

        return $this;
    }

    protected function new(string $class): MiscModel
    {
        $class = '\App\Models\\' . Str::studly($class);
        try {
            return app()->make($class);
        } catch (Exception $e) {
            throw new Exception("Unknown target '{$class}' for transforming entity");
        }
    }

    protected function attributes(): self
    {
        $oldAttributes = $this->child->getAttributes();
        unset($oldAttributes['id']);

        $this->fillable = $this->new->getFillable();
        foreach ($oldAttributes as $attribute => $value) {
            if ($attribute === 'name') {
                continue;
            }
            if (in_array($attribute, $this->fillable)) {
                $this->new->{$attribute} = $value;
            }
        }

        return $this;
    }

    protected function removePosts(): self
    {
        // Delete non compatible posts.
        Post::where('entity_id', $this->entity->id)
            ->leftJoin('post_layouts', 'posts.layout_id', '=', 'post_layouts.id')
            ->whereNotNull('post_layouts.entity_type_id')
            ->delete();

        return $this;
    }

    /**
     * If switching from an organisation to a family, we need to move the members?
     */
    protected function members(): self
    {
        if (
            $this->child->entityTypeId() == EntityTypeCode::Organisation->id() &&
            $this->new->entityTypeId() == EntityTypeCode::Family->id()
        ) {
            // @phpstan-ignore-next-line
            foreach ($this->child->members as $member) {
                $member->delete();
                // @phpstan-ignore-next-line
                $this->new->members()->attach($member->character_id);
            }
        } elseif (
            $this->child->entityTypeId() == EntityTypeCode::Family->id() &&
            $this->new->entityTypeId() == EntityTypeCode::Organisation->id()
        ) {
            // @phpstan-ignore-next-line
            foreach ($this->child->members as $character) {
                $orgMember = new OrganisationMember;
                $orgMember->character_id = $character->id;
                $orgMember->organisation_id = $this->new->id;
                $orgMember->role = '';
                $orgMember->save();
                // @phpstan-ignore-next-line
                $this->child->members()->detach($character->id);
            }
        } else {
            // Remove members when they aren't characters
            if (isset($this->child->members)) {
                foreach ($this->child->members as $member) {
                    // We make sure this isn't a character, because a family has members which are
                    // directly characters while orgs have members which are an in between entity.
                    if (! $member instanceof Character) {
                        $member->delete();
                    }
                }
            }
        }

        return $this;
    }

    protected function finish(): self
    {
        $type = $this->entity->entityType->name();
        // Update entity to its new type. We don't use a new entity to keep all mentions, attributes and
        // other related elements attached.
        $this->entity->type_id = $this->entityType->id;
        // Clean up the parent
        $this->entity->parent_id = null;
        // Reset status to the target category's default
        $this->entity->status_id = $this->defaultStatusId();
        // If attached to a misc model, save the entity_id
        if (isset($this->new)) {
            $this->entity->child()->associate($this->new);
        } else {
            $this->entity->child()->dissociate();
        }
        $this->entity->unsetRelation('child');
        $this->entity->saveQuietly();

        EntityLogger::entity($this->entity)->dirty('entity_type', $type)->update();

        if (isset($this->child)) {
            $this->child->entity = null;
            $this->child->delete();
            unset($this->child);
        }

        return $this;
    }

    protected function specialToMisc(): Entity
    {
        $firstLocation = $this->entity->locations()->first();
        $this->orphanChildren();

        // Create misc without calling its observers, to not create duplicates
        $this->new = $this->entityType->getMiscClass();
        $this->new->is_private = $this->entity->is_private;
        $this->new->campaign_id = $this->entity->campaign_id;
        $this->new->setRelation('entity', $this->entity);
        if ($firstLocation && $this->new->isFillable('location_id')) {
            // @phpstan-ignore-next-line
            $this->new->location_id = $firstLocation->id;
        }
        $this->new->save();

        // We need to get rid of the entity's locations, for now. In a future refactor, we can hopefully skip this part
        if (method_exists($this->new, 'locations')) {
            $this->new->locations()->sync($this->entity->locations()->get()->pluck('id'));
        } elseif (method_exists($this->new, 'entityLocations')) {
            // Most models use the entity.locations table so no mess needed.
        } else {
            $this->entity->locations()->sync([]);
        }

        $this->finish();

        return $this->entity;
    }

    protected function miscToSpecial(): Entity
    {
        $this->child = $this->entity->child;

        // Transfer over location_id to entityLocations
        // @phpstan-ignore-next-line
        if ($this->child->isFillable('location_id') && $this->child->location_id) {
            $this->entity->locations()->sync([$this->child->location_id]);
        }

        $this->finish();

        return $this->entity;
    }

    protected function defaultStatusId(): ?int
    {
        return CategoryStatus::inCampaign($this->entity->campaign)->where('category_id', $this->entityType->id)
            ->where('is_default', true)
            ->value('id');
    }

    protected function orphanChildren(): void
    {
        /** @var Entity $child */
        foreach ($this->entity->children as $child) {
            $child->parent_id = null;
            $child->save();
        }
    }
}
