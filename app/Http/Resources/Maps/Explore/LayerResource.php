<?php

namespace App\Http\Resources\Maps\Explore;

use App\Models\MapLayer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @property MapLayer $resource
 */
class LayerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $layer = $this->resource;
        $dimensions = $layer->dimensions();
        $map = $layer->map;
        $entity = $map?->entity;
        $campaignId = $map?->campaign_id;

        return [
            'id' => $layer->id,
            'name' => $layer->name,
            'type_id' => (int) ($layer->type_id ?? 0),
            'image' => $layer->image ? $layer->image->url() : ($layer->image_path ? Storage::url($layer->image_path) : null),
            'image_uuid' => $layer->image_uuid,
            'thumbnail' => $layer->hasImage() ? $layer->thumbnail(192, 144) : null,
            'width' => $dimensions['width'],
            'height' => $dimensions['height'],
            'position' => $layer->position,
            'visibility_id' => $layer->visibility_id?->value,
            'offset_x' => $layer->offset_x !== null ? (float) $layer->offset_x : 0.0,
            'offset_y' => $layer->offset_y !== null ? (float) $layer->offset_y : 0.0,
            'min_zoom' => $layer->min_zoom !== null ? (float) $layer->min_zoom : null,
            'max_zoom' => $layer->max_zoom !== null ? (float) $layer->max_zoom : null,
            'update_url' => ($campaignId && $entity)
                ? route('entities.map-layers.update', [$campaignId, $entity->id, $layer->id])
                : null,
            'destroy_url' => ($campaignId && $entity)
                ? route('entities.map-layers.destroy', [$campaignId, $entity->id, $layer->id])
                : null,
        ];
    }
}
