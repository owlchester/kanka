<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use App\Traits\ApiRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExploreMapLayer extends FormRequest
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
        /** @var Campaign|int|string|null $campaign */
        $campaign = $this->route('campaign');
        $campaignId = $campaign instanceof Campaign ? $campaign->id : $campaign;

        $rules = [
            'name' => 'required|string|max:191',
            'type_id' => 'required|integer|in:0,1,2',
            'image_uuid' => [
                'required',
                'string',
                Rule::exists('images', 'id')
                    ->where('campaign_id', $campaignId)
                    ->where('is_folder', false),
            ],
            'visibility_id' => 'required|integer|exists:visibilities,id',
            'offset_x' => 'nullable|numeric',
            'offset_y' => 'nullable|numeric',
            'min_zoom' => 'nullable|numeric|min:-20|max:25',
            'max_zoom' => 'nullable|numeric|min:-20|max:25|gte:min_zoom',
        ];

        if ($this->input('min_zoom') === null || $this->input('min_zoom') === '') {
            $rules['max_zoom'] = 'nullable|numeric|min:-20|max:25';
        }

        return $this->clean($rules);
    }
}
