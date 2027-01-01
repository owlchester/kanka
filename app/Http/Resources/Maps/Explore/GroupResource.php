<?php

namespace App\Http\Resources\Maps\Explore;

use App\Models\MapGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property MapGroup $resource
 */
class GroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $group = $this->resource;
        $map = $group->map;
        $entity = $map?->entity;
        $campaignId = $map?->campaign_id;

        return [
            'id' => $group->id,
            'name' => $group->name,
            'parent_id' => $group->parent_id,
            'position' => $group->position,
            'is_shown' => $group->is_shown,
            'colour' => $group->colour,
            'visibility_id' => $group->visibility_id?->value,
            'update_url' => ($campaignId && $entity)
                ? route('entities.map-groups.update', [$campaignId, $entity->id, $group->id])
                : null,
            'destroy_url' => ($campaignId && $entity)
                ? route('entities.map-groups.destroy', [$campaignId, $entity->id, $group->id])
                : null,
        ];
    }
}
