<?php

namespace App\Http\Controllers\Api\v1;

use App\Enums\CampaignVisibility;
use App\Http\Requests\StoreCampaign as Request;
use App\Http\Resources\CampaignResource;
use App\Models\Campaign;
use App\Models\CampaignDescription;
use App\Services\Campaign\CreateService;
use App\Services\Campaign\DeletionService;

class CampaignApiController extends ApiController
{
    public function __construct(
        protected CreateService $createService,
        protected DeletionService $deletionService,
    ) {}

    public function index(\Illuminate\Http\Request $request)
    {
        $campaigns = $request
            ->user()
            ->campaigns()
            ->with(['members', 'setting', 'roles', 'applications', 'members.user', 'description'])
            ->lastSync(request()->get('lastSync'))
            ->paginate();

        return CampaignResource::collection($campaigns);
    }

    public function show(Campaign $campaign)
    {
        $this->authorize('access', $campaign);
        $campaign->load('description');
        $resource = new CampaignResource($campaign);

        return $resource->withMentions();
    }

    public function store(Request $request)
    {
        $this->authorize('create', Campaign::class);

        $campaign = $this->createService->user($request->user())
            ->request($request)
            ->create();
        $campaign->refresh();

        return new CampaignResource($campaign);
    }

    public function update(Request $request, Campaign $campaign)
    {
        $this->authorize('update', $campaign);

        $data = $request->only(['name', 'locale']);
        if ($request->filled('visibility_id')) {
            $this->authorize('visibility', $campaign);
            if ((int) $request->input('visibility_id') === CampaignVisibility::unlisted->value && ! $campaign->premium()) {
                return response()->json([
                    'message' => __('campaigns/visibilities.helpers.premium'),
                ], 403);
            }
            $data['visibility_id'] = $request->input('visibility_id');
        }

        $campaign->update($data);

        $descriptionData = $request->only(['description', 'excerpt']);
        if (! empty($descriptionData)) {
            CampaignDescription::updateOrCreate(['campaign_id' => $campaign->id], $descriptionData);
        }

        return new CampaignResource($campaign->refresh());
    }

    public function destroy(Request $request, Campaign $campaign)
    {
        $this->authorize('delete', $campaign);

        $this->deletionService
            ->campaign($campaign)
            ->user($request->user())
            ->delete();

        return response()->json(null, 204);
    }
}
