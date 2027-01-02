<?php

namespace App\Http\Resources;

use App\Models\CampaignPlugin;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignPluginResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var CampaignPlugin $model */
        $model = $this->resource;

        return [
            'id' => $model->id,
            'campaign_id' => $model->campaign_id,
            'plugin_id' => $model->plugin_id,
            'plugin_version_id' => $model->plugin_version_id,
            'is_active' => (bool) $model->is_active,
            'name' => $model->plugin?->name,
            'uuid' => $model->plugin?->uuid,
            'type_id' => $model->plugin?->type_id,
            'version' => $model->version?->version,
            'created_by' => $model->created_by,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ];
    }
}
