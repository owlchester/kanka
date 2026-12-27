<?php

namespace App\Http\Requests;

use App\Traits\ApiRequest;
use Illuminate\Foundation\Http\FormRequest;

class UpdateExploreMapGroup extends FormRequest
{
    use ApiRequest;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'name' => 'required|string|max:191',
            'colour' => 'nullable|string|max:7',
            'parent_id' => 'nullable|integer|exists:map_groups,id',
            'visibility_id' => 'required|integer|exists:visibilities,id',
            'is_shown' => 'boolean',
        ];

        return $this->clean($rules);
    }
}
