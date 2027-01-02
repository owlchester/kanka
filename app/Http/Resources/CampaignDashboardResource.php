<?php

namespace App\Http\Resources;

use App\Models\CampaignDashboard;
use App\Models\CampaignDashboardRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignDashboardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var CampaignDashboard $model */
        $model = $this->resource;

        return [
            'id' => $model->id,
            'campaign_id' => $model->campaign_id,
            'name' => $model->name,
            'created_by' => $model->created_by,
            'roles' => $this->whenLoaded('roles', fn () => $model->roles->map(fn (CampaignDashboardRole $role) => [
                'id' => $role->id,
                'campaign_role_id' => $role->campaign_role_id,
                'is_visible' => (bool) $role->is_visible,
                'is_default' => (bool) $role->is_default,
            ])->values()),
            'widgets' => CampaignDashboardWidgetResource::collection($this->whenLoaded('widgets')),
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ];
    }
}
