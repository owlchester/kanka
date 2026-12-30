<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\StoreTimelineEra as Request;
use App\Http\Resources\TimelineEraResource as Resource;
use App\Models\Campaign;
use App\Models\Timeline;
use App\Models\TimelineEra;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TimelineEraApiController extends ApiController
{
    /**
     * @return AnonymousResourceCollection
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign, Timeline $timeline)
    {
        $this->authorize('access', $campaign);
        $this->authorize('view', $timeline->entity);

        return Resource::collection($timeline->eras()->paginate());
    }

    /**
     * @return resource
     */
    public function show(Campaign $campaign, Timeline $timeline, TimelineEra $timelineEra)
    {
        $this->authorize('access', $campaign);
        $this->authorize('view', $timeline->entity);
        $this->ensureBelongsTo($timeline->campaign_id, $campaign->id);
        $this->ensureBelongsTo($timelineEra->timeline_id, $timeline->id);

        return new Resource($timelineEra);
    }

    /**
     * @return resource
     *
     * @throws AuthorizationException
     */
    public function store(Request $request, Campaign $campaign, Timeline $timeline)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $timeline->entity);
        $data = $request->validated();
        $data['timeline_id'] = $timeline->id;
        $model = TimelineEra::create($data);
        $model->refresh();

        return new Resource($model);
    }

    /**
     * @return resource
     *
     * @throws AuthorizationException
     */
    public function update(
        Request $request,
        Campaign $campaign,
        Timeline $timeline,
        TimelineEra $timelineEra
    ) {
        $this->authorize('access', $campaign);
        $this->authorize('update', $timeline->entity);
        $this->ensureBelongsTo($timeline->campaign_id, $campaign->id);
        $this->ensureBelongsTo($timelineEra->timeline_id, $timeline->id);
        $data = $request->validated();
        unset($data['timeline_id']);
        $timelineEra->update($data);

        return new Resource($timelineEra);
    }

    /**
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(
        \Illuminate\Http\Request $request,
        Campaign $campaign,
        Timeline $timeline,
        TimelineEra $timelineEra
    ) {
        $this->authorize('access', $campaign);
        $this->authorize('update', $timeline->entity);
        $this->ensureBelongsTo($timeline->campaign_id, $campaign->id);
        $this->ensureBelongsTo($timelineEra->timeline_id, $timeline->id);
        $timelineEra->delete();

        return response()->json(null, 204);
    }
}
