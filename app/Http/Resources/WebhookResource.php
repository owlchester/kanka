<?php

namespace App\Http\Resources;

use App\Models\Webhook;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Webhook $model */
        $model = $this->resource;

        return [
            'id' => $model->id,
            'campaign_id' => $model->campaign_id,
            'action' => $model->action,
            'type' => $model->type,
            'url' => $model->url,
            'message' => $model->message,
            'status' => (bool) $model->status,
            'settings' => $model->settings,
            'tags' => $this->whenLoaded('tags', fn () => $model->tags->pluck('id')->values()),
            'created_at' => $model->created_at,
            'created_by' => $model->created_by,
            'updated_at' => $model->updated_at,
            'updated_by' => $model->updated_by,
        ];
    }
}
