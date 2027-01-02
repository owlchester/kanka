<?php

namespace App\Http\Controllers\Api\v1;

use App\Enums\CampaignImportStatus;
use App\Http\Resources\CampaignImportResource;
use App\Models\Campaign;
use App\Models\CampaignImport;
use App\Services\Campaign\Import\PrepareService;
use App\Services\Campaign\Import\SignedUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CampaignImportApiController extends ApiController
{
    public function __construct(
        protected PrepareService $prepareService,
        protected SignedUploadService $signedUploadService,
    ) {}

    public function index(Campaign $campaign): AnonymousResourceCollection
    {
        $this->authorize('access', $campaign);
        $this->authorize('setting', $campaign);

        return CampaignImportResource::collection(
            $campaign->campaignImports()
                ->where('status_id', '<>', CampaignImportStatus::PREPARED)
                ->orderByDesc('updated_at')
                ->paginate()
        );
    }

    public function show(Campaign $campaign, CampaignImport $campaignImport): CampaignImportResource
    {
        $this->authorize('access', $campaign);
        $this->authorize('setting', $campaign);
        $this->ensureBelongsTo($campaignImport->campaign_id, $campaign->id);

        return new CampaignImportResource($campaignImport);
    }

    public function prepare(Request $request, Campaign $campaign): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('setting', $campaign);

        $import = $this->prepareService
            ->campaign($campaign)
            ->user($request->user())
            ->token();

        return (new CampaignImportResource($import))->response()->setStatusCode(201);
    }

    public function presign(Request $request, Campaign $campaign, CampaignImport $campaignImport): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('setting', $campaign);
        $this->ensureBelongsTo($campaignImport->campaign_id, $campaign->id);

        if (! $campaignImport->isPrepared()) {
            return response()->json(['message' => 'Import is not in a prepared state.'], 422);
        }

        $validated = $request->validate([
            'ext' => 'required|in:zip,csv',
            'type' => 'nullable|in:markdown,csv,backup',
        ]);

        $ext = $validated['ext'];
        $type = $validated['type'] ?? ($ext === 'csv' ? 'csv' : 'backup');

        if (($type === 'csv' && $ext !== 'csv') || (in_array($type, ['markdown', 'backup'], true) && $ext !== 'zip')) {
            return response()->json(['message' => 'File extension does not match import type.'], 422);
        }

        if ($type === 'backup') {
            $this->authorize('import', $campaign);
        }

        $result = $this->signedUploadService->campaign($campaign)->presign($campaignImport, $ext, $type);

        return response()->json($result);
    }

    public function confirm(Campaign $campaign, CampaignImport $campaignImport): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('setting', $campaign);
        $this->ensureBelongsTo($campaignImport->campaign_id, $campaign->id);

        if (! $campaignImport->isPrepared()) {
            return response()->json(['message' => 'Import is not in a prepared state.'], 422);
        }

        if ($campaignImport->isBackup()) {
            $this->authorize('import', $campaign);
        }

        $this->signedUploadService->campaign($campaign)->confirm($campaignImport);

        return response()->json([
            'success' => true,
            'data' => new CampaignImportResource($campaignImport->refresh()),
        ]);
    }
}
