<?php

namespace App\Services\Search;

use App\Models\Entity;
use App\Services\Images\Avatar;
use App\Traits\CampaignAware;
use App\Traits\EntityTypeAware;
use App\Traits\RequestAware;
use App\Traits\Search\Orderable;
use Illuminate\Database\Eloquent\Builder;

class TemplateSearchService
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
        $this->query = Entity::inTypes($this->entityType->id);
        if (! empty($excludes)) {
            $this->query->whereNotIn('id', [$excludes]);
        }
        $this->query->with($with);
        $this->order($term);

        $query = $this->query->template(); // @phpstan-ignore-line
        if ($this->entityType->isStandard()) {
            $query->whereHasMorph('child', $this->entityType->getMiscClass()::class);
        }

        return DropdownPaginator::execute(
            $query,
            $this->request,
            function (Entity $entity): array {
                return [
                    'id' => $entity->id,
                    'entity_id' => $entity->id,
                    'name' => $entity->name,
                    'text' => $entity->name,
                    'image' => Avatar::for($entity)->fallback()->size(40)->thumbnail(),
                    'url' => $entity->url(),
                ];
            },
            legacyLimit: 10
        );
    }
}
