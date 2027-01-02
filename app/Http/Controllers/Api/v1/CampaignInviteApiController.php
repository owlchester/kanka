<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\StoreCampaignInvite;
use App\Http\Resources\CampaignInviteResource;
use App\Models\Campaign;
use App\Models\CampaignInvite;
use App\Models\CampaignRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CampaignInviteApiController extends ApiController
{
    public function index(Campaign $campaign): AnonymousResourceCollection
    {
        $this->authorize('access', $campaign);
        $this->authorize('invite', $campaign);

        return CampaignInviteResource::collection(
            $campaign->invites()->orderByDesc('created_at')->paginate()
        );
    }

    public function show(Campaign $campaign, CampaignInvite $campaignInvite): CampaignInviteResource
    {
        $this->authorize('access', $campaign);
        $this->authorize('invite', $campaign);
        $this->ensureBelongsTo($campaignInvite->campaign_id, $campaign->id);

        return new CampaignInviteResource($campaignInvite);
    }

    public function store(StoreCampaignInvite $request, Campaign $campaign): CampaignInviteResource|JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('invite', $campaign);

        if (! $campaign->canHaveMoreMembers()) {
            return response()->json([
                'message' => 'Maximum number of campaign members reached.',
                'limit' => config('limits.campaigns.members'),
            ], 403);
        }

        $role = CampaignRole::findOrFail($request->input('role_id'));
        $this->ensureBelongsTo($role->campaign_id, $campaign->id);

        $data = $request->only('role_id', 'validity');
        $data['campaign_id'] = $campaign->id;

        $invite = CampaignInvite::create($data);

        return (new CampaignInviteResource($invite))->response()->setStatusCode(201);
    }

    public function destroy(Campaign $campaign, CampaignInvite $campaignInvite): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('invite', $campaign);
        $this->ensureBelongsTo($campaignInvite->campaign_id, $campaign->id);

        $campaignInvite->delete();

        return response()->json(null, 204);
    }
}
