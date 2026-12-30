<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\StoreTimelineElement as Request;
use App\Http\Resources\TimelineElementResource as Resource;
use App\Models\Campaign;
use App\Models\Timeline;
use App\Models\TimelineElement;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TimelineElementApiController extends ApiController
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

        return Resource::collection($timeline->elements()->paginate());
    }

    /**
     * @return resource
     */
    public function show(Campaign $campaign, Timeline $timeline, TimelineElement $timelineElement)
    {
        $this->authorize('access', $campaign);
        $this->authorize('view', $timeline->entity);
        $this->ensureBelongsTo($timeline->campaign_id, $campaign->id);
        $this->ensureBelongsTo($timelineElement->timeline_id, $timeline->id);

        return new Resource($timelineElement);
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
        $model = TimelineElement::create($data);
        $model->refresh();

        return new Resource($model);
    }

    /**
     * @return resource
     */
    public function update(
        Request $request,
        Campaign $campaign,
        Timeline $timeline,
        TimelineElement $timelineElement
    ) {
        $this->authorize('access', $campaign);
        $this->authorize('update', $timeline->entity);
        $this->ensureBelongsTo($timeline->campaign_id, $campaign->id);
        $this->ensureBelongsTo($timelineElement->timeline_id, $timeline->id);
        $data = $request->validated();
        unset($data['timeline_id']);
        $timelineElement->update($data);

        return new Resource($timelineElement);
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
        TimelineElement $timelineElement
    ) {
        $this->authorize('access', $campaign);
        $this->authorize('update', $timeline->entity);
        $this->ensureBelongsTo($timeline->campaign_id, $campaign->id);
        $this->ensureBelongsTo($timelineElement->timeline_id, $timeline->id);
        $timelineElement->delete();

        return response()->json(null, 204);
    }
}
