<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\Campaigns\StoreDefaults;
use App\Models\Campaign;
use Illuminate\Http\JsonResponse;

class CampaignDefaultsApiController extends ApiController
{
    public function show(Campaign $campaign): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $campaign);

        return response()->json([
            'data' => $this->formatDefaults($campaign),
        ]);
    }

    public function update(StoreDefaults $request, Campaign $campaign): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $campaign);

        $data = $request->validated();

        foreach (['settings', 'ui_settings'] as $attribute) {
            if (isset($data[$attribute])) {
                $data[$attribute] = array_replace($campaign->{$attribute} ?? [], $data[$attribute]);
            }
        }

        $campaign->update($data);
        $campaign->refresh();

        return response()->json([
            'data' => $this->formatDefaults($campaign),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatDefaults(Campaign $campaign): array
    {
        return [
            'entity_visibility' => (bool) $campaign->entity_visibility,
            'entity_personality_visibility' => (bool) $campaign->entity_personality_visibility,
            'settings' => $campaign->settings ?? [],
            'ui_settings' => $campaign->ui_settings ?? [],
        ];
    }
}
