<?php

namespace App\Http\Requests\Campaigns;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDefaults extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'entity_visibility' => 'boolean',
            'entity_personality_visibility' => 'boolean',
            'settings' => 'array',
            'settings.default_visibility' => 'nullable|string|in:admin,members,self,admin-self',
            'settings.gallery_visibility' => 'nullable|string|in:admin,members,self,admin-self',
            'settings.private_mention_visibility' => 'boolean',
            'ui_settings' => 'array',
            'ui_settings.connections' => 'nullable|integer|in:0,1,2',
            'ui_settings.connections_mode' => 'nullable|integer|in:0,1,2,3',
            'ui_settings.post_collapsed' => 'boolean',
            'ui_settings.descendants' => 'boolean',
        ];
    }
}
