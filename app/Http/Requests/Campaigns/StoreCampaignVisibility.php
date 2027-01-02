<?php

namespace App\Http\Requests\Campaigns;

use App\Enums\CampaignVisibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreCampaignVisibility extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        $campaign = $this->route('campaign');
        if (! ($this->user()?->can('visibility', $campaign) ?? false)) {
            return false;
        }

        if ((int) $this->input('visibility_id') === CampaignVisibility::unlisted->value && ! $campaign?->premium()) {
            return false;
        }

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
            'visibility_id' => ['required', new Enum(CampaignVisibility::class)],
        ];

        return $rules;
    }
}
