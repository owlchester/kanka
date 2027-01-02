<?php

namespace App\Http\Resources;

use App\Models\CampaignExport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CampaignExportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var CampaignExport $model */
        $model = $this->resource;
        $isExpired = empty($model->path) || ! $model->finished();

        return [
            'id' => $model->id,
            'campaign_id' => $model->campaign_id,
            'type' => $model->type,
            'status' => $model->status?->value,
            'status_name' => $model->status?->name,
            'size' => $model->size,
            'progress' => $model->progress,
            'download_url' => $isExpired ? null : Storage::disk('s3')->url($model->path),
            'created_by' => $model->created_by,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ];
    }
}
