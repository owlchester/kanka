<?php

namespace App\Http\Controllers\Api\v1;

use App\Events\Campaigns\Webhooks\WebhookTested;
use App\Http\Requests\StoreWebhook;
use App\Http\Resources\WebhookResource;
use App\Jobs\TestWebhookJob;
use App\Models\Campaign;
use App\Models\Webhook;
use App\Services\Campaign\Webhooks\SaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WebhookApiController extends ApiController
{
    public function __construct(protected SaveService $service) {}

    public function index(Campaign $campaign): AnonymousResourceCollection
    {
        $this->authorize('access', $campaign);
        $this->authorize('webhooks', $campaign);

        return WebhookResource::collection(
            $campaign->webhooks()->with('tags')->orderByDesc('updated_at')->paginate()
        );
    }

    public function show(Campaign $campaign, Webhook $webhook): WebhookResource
    {
        $this->authorize('access', $campaign);
        $this->authorize('webhooks', $campaign);
        $this->ensureBelongsTo($webhook->campaign_id, $campaign->id);

        return new WebhookResource($webhook->load('tags'));
    }

    public function store(StoreWebhook $request, Campaign $campaign): WebhookResource|JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('webhooks', $campaign);

        if (! $campaign->premium()) {
            return response()->json([
                'message' => __('campaigns/webhooks.error.pitch'),
            ], 403);
        }

        $webhook = $this->service
            ->campaign($campaign)
            ->user($request->user())
            ->request($request)
            ->save();

        return (new WebhookResource($webhook->load('tags')))->response()->setStatusCode(201);
    }

    public function update(StoreWebhook $request, Campaign $campaign, Webhook $webhook): WebhookResource
    {
        $this->authorize('access', $campaign);
        $this->authorize('webhooks', $campaign);
        $this->ensureBelongsTo($webhook->campaign_id, $campaign->id);

        $this->service
            ->campaign($campaign)
            ->user($request->user())
            ->webhook($webhook)
            ->request($request)
            ->save();

        return new WebhookResource($webhook->refresh()->load('tags'));
    }

    public function destroy(Campaign $campaign, Webhook $webhook): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('webhooks', $campaign);
        $this->ensureBelongsTo($webhook->campaign_id, $campaign->id);

        $webhook->delete();

        return response()->json(null, 204);
    }

    public function toggle(Campaign $campaign, Webhook $webhook): WebhookResource
    {
        $this->authorize('access', $campaign);
        $this->authorize('webhooks', $campaign);
        $this->ensureBelongsTo($webhook->campaign_id, $campaign->id);

        $webhook->update(['status' => ! $webhook->status]);

        return new WebhookResource($webhook->refresh()->load('tags'));
    }

    public function test(Request $request, Campaign $campaign, Webhook $webhook): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('webhooks', $campaign);
        $this->ensureBelongsTo($webhook->campaign_id, $campaign->id);

        if (! $campaign->premium()) {
            return response()->json([
                'message' => __('campaigns/webhooks.error.pitch'),
            ], 403);
        }

        TestWebhookJob::dispatch($campaign, $request->user(), $webhook);
        WebhookTested::dispatch($webhook, $request->user());

        return response()->json([
            'success' => true,
            'message' => __('campaigns/webhooks.test.success'),
        ]);
    }
}
