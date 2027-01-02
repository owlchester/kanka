<?php

namespace App\Http\Resources;

use App\Models\EventParticipant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventParticipantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EventParticipant $model */
        $model = $this->resource;

        return [
            'id' => $model->id,
            'event_id' => $model->event_id,
            'entity_id' => $model->entity_id,
            'group_id' => $model->group_id,
            'role' => $model->role,
            'position' => $model->position,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ];
    }
}
