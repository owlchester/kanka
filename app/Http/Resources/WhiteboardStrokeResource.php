<?php

namespace App\Http\Resources;

use App\Models\WhiteboardStroke;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WhiteboardStrokeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var WhiteboardStroke $model */
        $model = $this->resource;

        return [
            'id' => $model->id,
            'shape_id' => $model->shape_id,
            'points' => $model->unpack(),
            'color' => $model->color,
            'width' => $model->width,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ];
    }
}
