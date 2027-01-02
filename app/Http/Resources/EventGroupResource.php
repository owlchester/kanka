<?php

namespace App\Http\Resources;

use App\Models\EventGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventGroupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EventGroup $model */
        $model = $this->resource;

        return [
            'id' => $model->id,
            'event_id' => $model->event_id,
            'name' => $model->name,
            'position' => $model->position,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ];
    }
}
