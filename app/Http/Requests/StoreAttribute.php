<?php

namespace App\Http\Requests;

use App\Enums\AttributeType;
use App\Traits\ApiRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreAttribute extends FormRequest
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
        return $this->clean([
            'name' => 'required|string|max:191',
            'value' => 'nullable|string',
            'type' => 'nullable|string',
            'type_id' => ['nullable', new Enum(AttributeType::class)],
            'api_key' => 'nullable|string|max:20',
            'is_private' => 'nullable|boolean',
            'is_hidden' => 'nullable|boolean',
            'is_pinned' => 'nullable|boolean',
            'default_order' => 'nullable|integer',
            'origin_attribute_id' => 'nullable|integer|exists:attributes,id',
        ]);
    }
}
