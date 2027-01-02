<?php

namespace App\Http\Resources;

use App\Models\CampaignImport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignImportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var CampaignImport $model */
        $model = $this->resource;

        return [
            'id' => $model->id,
            'campaign_id' => $model->campaign_id,
            'user_id' => $model->user_id,
            'type' => $model->importType(),
            'status_id' => $model->status_id?->value,
            'status' => $model->status_id?->name,
            'config' => $model->config,
            'logs' => $model->logs,
            'errors' => $model->errors,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ];
    }
}
