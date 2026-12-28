<?php

namespace App\Services\Search;

use App\Enums\EntityTypeCode;
use App\Models\Character;
use App\Models\Entity;
use App\Models\Tag;
use App\Services\Images\Avatar;
use App\Traits\CampaignAware;
use App\Traits\EntityTypeAware;
use App\Traits\RequestAware;
use App\Traits\Search\Orderable;
use Illuminate\Database\Eloquent\Builder;

class LiveSearchService
{
    use CampaignAware;
    use EntityTypeAware;
    use Orderable;
    use RequestAware;

    protected Builder $query;

    public function search(): array
    {
        if (! $this->entityType->hasEntity()) {
            return DropdownPaginator::emptyResponse($this->request);
        }

        $term = mb_trim($this->request->get('q') ?? '');
        $excludes = $this->request->has('exclude') ? $this->request->get('exclude') : null;

        $with = ['image', 'entityType'];
        $withParent = $this->request->filled('with-parent') && $this->entityType->id === EntityTypeCode::Ability->id();
        if ($withParent) {
            $with[] = 'parent';
        }
        $withFamily = $this->request->filled('with-family') && $this->entityType->id === EntityTypeCode::Character->id();
        $withChild = $withFamily || $this->entityType->code === 'tag';
        if ($withFamily) {
            $with['child'] = fn ($child) => $child->morphWith([
                Character::class => ['families.entity'],
            ]);
        } elseif ($withChild) {
            $with[] = 'child';
        }
        $this->query = Entity::inTypes($this->entityType->id);
        if ($this->entityType->isStandard()) {
            $this->query->whereHasMorph('child', $this->entityType->getMiscClass()::class);
        }
        if (! empty($excludes)) {
            $this->query->whereNotIn('id', [$excludes]);
        }
        $this->query->with($with);
        $this->order($term);

        $onlyEntity = $this->request->filled('entity');

        return DropdownPaginator::execute(
            $this->query,
            $this->request,
            function (Entity $entity) use ($withChild, $withParent, $onlyEntity): array {
                $child = $withChild ? $entity->child : null;
                $format = [
                    'id' => $this->entityType->isCustom() || $onlyEntity ? $entity->id : $entity->entity_id,
                    'entity_id' => $entity->id,
                    'name' => $entity->name,
                    'text' => $entity->name,
                ];
                if ($withParent && $entity->parent) {
                    $format['text'] .= ' (' . $entity->parent->name . ')';
                }
                if ($this->entityType->code === 'tag' && $child instanceof Tag && $child->hasColour()) {
                    $format['colour'] = $child->colour;
                    $format['colour_style'] = $child->colourStyle();
                }
                $format['image'] = Avatar::for($entity)->fallback()->size(40)->thumbnail();
                $format['url'] = $entity->url();

                if ($this->request->filled('with-family') && $child instanceof Character) {
                    $families = $child->families->pluck('name')->toArray();
                    if (! empty($families)) {
                        $format['text'] .= ' (' . implode(', ', $families) . ')';
                    }
                }

                return $format;
            },
            legacyLimit: 10
        );
    }
}
