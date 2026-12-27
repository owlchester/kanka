<?php

namespace App\Http\Requests;

use App\Enums\UiTheme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSettingsLayout extends FormRequest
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
        return [
            'theme' => ['nullable', 'string', Rule::in(UiTheme::nonDefaultValues())],
            'date_format' => ['nullable', 'string', 'in:Y-m-d,d.m.Y,d-m-y,m/d/Y'],
            'campaign_switcher_order_by' => ['nullable', 'string', 'in:r_date_created,alphabetical,r_alphabetical,date_joined,r_date_joined'],
            'entry_form_layout' => ['sometimes', 'required', 'in:legacy,modern'],
            'editor' => ['nullable', 'string', 'in:tiptap,legacy'],
            'advanced_mentions' => ['nullable', 'boolean'],
        ];
    }
}
