<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Middleware\Campaigns\Boosted;
use App\Http\Requests\StoreCampaignStyle as Request;
use App\Http\Resources\CampaignStyleResource as Resource;
use App\Models\Campaign;
use App\Models\CampaignStyle;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CampaignStyleApiController extends ApiController
{
    public function __construct()
    {
        $this->middleware(Boosted::class, ['except' => 'index']);
    }

    /**
     * @return AnonymousResourceCollection
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign)
    {
        $this->authorize('access', $campaign);

        return Resource::collection(
            $campaign
                ->styles()
                ->paginate()
        );
    }

    /**
     * @return resource
     */
    public function show(Campaign $campaign, CampaignStyle $campaignStyle)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $campaign);
        $this->ensureBelongsTo($campaignStyle->campaign_id, $campaign->id);

        return new Resource($campaignStyle);
    }

    /**
     * @return resource|JsonResponse
     *
     * @throws AuthorizationException
     */
    public function store(Request $request, Campaign $campaign)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $campaign);

        if (! $campaign->canHaveMoreStyles()) {
            $limit = $campaign->styleLimit();
            $maxLimit = max(
                (int) config('limits.campaigns.styles.wyvern'),
                (int) config('limits.campaigns.styles.elemental'),
            );
            $message = $limit < $maxLimit
                ? __('campaigns/styles.errors.subscription_upgrade', ['max' => $limit, 'upgrade' => $maxLimit])
                : __('campaigns/styles.errors.max_reached', ['max' => $limit]);

            return response()->json(['error' => $message], 422);
        }

        $model = new CampaignStyle($request->validated());
        $model->campaign_id = $campaign->id;
        $model->save();
        $model->refresh();

        return new Resource($model);
    }

    /**
     * @return resource
     */
    public function update(Request $request, Campaign $campaign, CampaignStyle $campaignStyle)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $campaign);
        $this->ensureBelongsTo($campaignStyle->campaign_id, $campaign->id);
        $campaignStyle->update($request->validated());

        return new Resource($campaignStyle);
    }

    /**
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(Campaign $campaign, CampaignStyle $campaignStyle)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $campaign);
        $this->ensureBelongsTo($campaignStyle->campaign_id, $campaign->id);
        $campaignStyle->delete();

        return response()->json(null, 204);
    }
}
