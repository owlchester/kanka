<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSettingsProfile extends FormRequest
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
            'name' => 'required|string|min:2|max:191',
            'profile.show_activity' => 'boolean',
            'profile.marketplace_name' => 'nullable|string|max:32',
            'profile.pronouns' => 'nullable|string|max:45',
            'profile.bio' => 'nullable|string|max:300',
            'profile.link' => 'nullable|string|url|max:90',
            'profile.hide_subscription' => 'nullable|boolean',
            'newsletter' => 'boolean',
            'has_last_login_sharing' => 'boolean',
            'avatar' => 'mimes:jpeg,png,jpg,gif,webp|max:8192',
        ];

        return $rules;
    }
}
