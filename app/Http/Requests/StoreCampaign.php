<?php

namespace App\Http\Requests;

use App\Enums\UiFont;
use App\Enums\UiTheme;
use App\Facades\Domain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCampaign extends FormRequest
{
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
        $rules = [
            'name' => 'required|string|min:4|max:191',
            'description' => 'nullable|string',
            'locale' => 'nullable|string',
            'systems' => 'array',
            'systems.*' => 'distinct|exists:game_systems,id',
            'entity_visibility' => 'nullable',
            'entity_personality_visibility' => 'nullable',
            'css' => 'nullable|string',
            'ui_settings.theme' => ['nullable', 'string', Rule::in(UiTheme::values())],
            'ui_settings.font' => ['nullable', 'string', Rule::in(UiFont::nonDefaultValues())],
        ];

        if ((Domain::isApi()) && ! request()->isMethod('POST')) {
            $rules['name'] = 'string|min:4';
        }

        return $rules;
    }
}
