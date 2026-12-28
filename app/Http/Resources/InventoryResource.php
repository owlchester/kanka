<?php

namespace App\Http\Resources;

use App\Models\Inventory;
use Illuminate\Http\Request;

class InventoryResource extends EntityChild
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray($request)
    {
        /** @var Inventory $model */
        $model = $this->resource;

        return $this->onEntity([
            'item_id' => $model->item_id,
            'name' => $model->name,
            'position' => $model->position,
            'amount' => $model->amount,
            'visibility_id' => $model->visibility_id,
            'is_equipped' => $model->is_equipped,
            'copy_item_entry' => $model->copy_item_entry,
            'description' => $model->description,
            'sort_order' => $model->sort_order,
            'price' => $model->price,
            'weight' => $model->weight,
            'charges' => $model->charges,
        ]);
    }
}
