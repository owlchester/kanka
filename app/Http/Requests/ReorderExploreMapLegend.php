<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderExploreMapLegend extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'groups' => 'sometimes|array',
            'groups.*.id' => 'required|integer|distinct',
            'groups.*.parent_id' => 'nullable|integer',
            'groups.*.position' => 'required|integer|min:1',
            'pins' => 'sometimes|array',
            'pins.*.id' => 'required|integer|distinct',
            'pins.*.group_id' => 'nullable|integer',
            'pins.*.position' => 'required|integer|min:1',
        ];
    }
}
