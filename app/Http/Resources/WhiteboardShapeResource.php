<?php

namespace App\Http\Resources;

use App\Models\WhiteboardShape;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WhiteboardShapeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var WhiteboardShape $model */
        $model = $this->resource;

        return [
            'id' => $model->id,
            'whiteboard_id' => $model->whiteboard_id,
            'group_id' => $model->group_id,
            'type' => $model->type,
            'x' => $model->x,
            'y' => $model->y,
            'width' => $model->width,
            'height' => $model->height,
            'rotation' => $model->rotation,
            'z_index' => $model->z_index,
            'is_locked' => (bool) $model->is_locked,
            'shape' => $model->shape,
            'strokes' => WhiteboardStrokeResource::collection($this->whenLoaded('strokes')),
            'created_at' => $model->created_at,
            'created_by' => $model->created_by,
            'updated_at' => $model->updated_at,
            'updated_by' => $model->updated_by,
        ];
    }
}
