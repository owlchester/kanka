<?php

namespace App\Http\Requests;

use App\Traits\ApiRequest;
use Illuminate\Foundation\Http\FormRequest;

class StoreInventory extends FormRequest
{
    use ApiRequest;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'entity_id' => 'required|integer|exists:entities,id',
            'name' => 'nullable|string|max:45|required_without:item_id',
            'item_id' => 'nullable|array|required_without:name',
            'item_id.*' => 'integer|exists:items,id',
            'amount' => 'required|numeric|min:0',
            'position' => 'nullable|string|max:191',
            'description' => 'nullable|string|max:2000',
            'visibility_id' => 'nullable|integer|exists:visibilities,id',
            'image_uuid' => 'nullable|exists:images,id',
            'is_equipped' => 'boolean',
            'copy_item_entry' => 'nullable|boolean',
            'price' => 'nullable|string|max:45',
            'weight' => 'nullable|string|max:45',
            'charges' => 'nullable|string|max:45',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }
}
