<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\CampaignExportResource;
use App\Models\Campaign;
use App\Models\CampaignExport;
use App\Services\Campaign\Exports\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class CampaignExportApiController extends ApiController
{
    public function __construct(protected QueueService $queueService) {}

    public function index(Campaign $campaign): AnonymousResourceCollection
    {
        $this->authorize('access', $campaign);
        $this->authorize('setting', $campaign);

        return CampaignExportResource::collection(
            $campaign->campaignExports()->orderByDesc('created_at')->paginate()
        );
    }

    public function show(Campaign $campaign, CampaignExport $campaignExport): CampaignExportResource
    {
        $this->authorize('access', $campaign);
        $this->authorize('setting', $campaign);
        $this->ensureBelongsTo($campaignExport->campaign_id, $campaign->id);

        return new CampaignExportResource($campaignExport);
    }

    public function store(Request $request, Campaign $campaign): CampaignExportResource|JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('setting', $campaign);

        $validated = $request->validate([
            'type' => 'nullable|integer|in:1,2',
        ]);

        $type = $validated['type'] ?? 1;

        if (! $request->user()->can('export', $campaign)) {
            return response()->json([
                'message' => __('campaigns/export.errors.limit', ['campaign' => $campaign->name]),
            ], 429);
        }

        if ((int) $type === 2 && ! $campaign->premium()) {
            return response()->json([
                'message' => __('campaigns/export.errors.premium'),
            ], 403);
        }

        $this->queueService
            ->campaign($campaign)
            ->user($request->user())
            ->type($type)
            ->queue();

        $export = $campaign->campaignExports()->latest('id')->firstOrFail();

        return (new CampaignExportResource($export))->response()->setStatusCode(201);
    }

    public function download(Campaign $campaign, CampaignExport $campaignExport): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('setting', $campaign);
        $this->ensureBelongsTo($campaignExport->campaign_id, $campaign->id);

        if (! $campaignExport->finished() || empty($campaignExport->path)) {
            return response()->json([
                'message' => 'Export is not ready for download.',
            ], 404);
        }

        return response()->json([
            'url' => Storage::disk('s3')->url($campaignExport->path),
        ]);
    }
}
