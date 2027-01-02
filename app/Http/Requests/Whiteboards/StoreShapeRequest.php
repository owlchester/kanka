<?php

namespace App\Http\Requests\Whiteboards;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreShapeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->whiteboard->entity);
    }

    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing([
            'scale_x' => 1,
            'scale_y' => 1,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => 'required|string',
            'x' => 'required|numeric',
            'y' => 'required|numeric',
            'scale_x' => 'numeric',
            'scale_y' => 'numeric',
            'rotation' => 'nullable|numeric',
            'width' => 'required|numeric',
            'height' => 'required|numeric',
            'is_locked' => 'boolean',
            'z_index' => 'integer|integer',
        ];
    }
}
