<?php

namespace App\Http\Resources;

use App\Models\Whiteboard;
use Illuminate\Http\Request;

class WhiteboardResource extends EntityResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        /** @var Whiteboard $model */
        $model = $this->resource;

        return $this->entity([
            'board_data' => $model->data,
        ]);
    }
}
