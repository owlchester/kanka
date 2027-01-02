<?php

namespace App\Http\Resources;

use App\Models\CampaignInvite;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignInviteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var CampaignInvite $model */
        $model = $this->resource;

        return [
            'id' => $model->id,
            'campaign_id' => $model->campaign_id,
            'role_id' => $model->role_id,
            'token' => $model->token,
            'join_url' => route('campaigns.join', [$model->token]),
            'is_active' => (bool) $model->is_active,
            'validity' => $model->validity,
            'created_by' => $model->created_by,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ];
    }
}
