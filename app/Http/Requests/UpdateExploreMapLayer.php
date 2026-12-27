<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use App\Traits\ApiRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExploreMapLayer extends FormRequest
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
            'name' => 'sometimes|required|string|max:191',
            'type_id' => 'sometimes|required|integer|in:0,1,2',
            'image_uuid' => [
                'sometimes',
                'nullable',
                'string',
                Rule::exists('images', 'id')
                    ->where('campaign_id', $campaignId)
                    ->where('is_folder', false),
            ],
            'visibility_id' => 'sometimes|required|integer|exists:visibilities,id',
            'offset_x' => 'sometimes|nullable|numeric',
            'offset_y' => 'sometimes|nullable|numeric',
            'min_zoom' => 'sometimes|nullable|numeric|min:-20|max:25',
            'max_zoom' => 'sometimes|nullable|numeric|min:-20|max:25',
        ];

        $minZoom = $this->input('min_zoom');
        $maxZoom = $this->input('max_zoom');
        if ($minZoom !== null && $minZoom !== '' && $maxZoom !== null && $maxZoom !== '') {
            $rules['max_zoom'] = 'sometimes|nullable|numeric|min:-20|max:25|gte:min_zoom';
        }

        return $this->clean($rules);
    }
}
