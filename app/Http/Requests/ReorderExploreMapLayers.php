<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderExploreMapLayers extends FormRequest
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
            'layers' => 'required|array|min:1',
            'layers.*' => 'required|integer|distinct',
        ];
    }
}
