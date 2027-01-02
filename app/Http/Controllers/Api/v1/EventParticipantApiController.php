<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\SaveEventParticipants;
use App\Http\Requests\StoreEventGroup;
use App\Http\Requests\StoreEventParticipant;
use App\Http\Resources\EventGroupResource;
use App\Http\Resources\EventParticipantResource;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\Event;
use App\Models\EventGroup;
use App\Models\EventParticipant;
use App\Services\Events\ParticipantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventParticipantApiController extends ApiController
{
    public function __construct(protected ParticipantService $service) {}

    public function index(Campaign $campaign, Event $event): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($event->campaign_id, $campaign->id);
        $this->authorize('view', $event->entity);

        return response()->json([
            'data' => $this->service->state($event),
        ]);
    }

    public function store(StoreEventParticipant $request, Campaign $campaign, Event $event): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($event->campaign_id, $campaign->id);
        $this->authorize('update', $event->entity);

        $data = $request->validated();
        $entity = Entity::findOrFail($data['entity_id']);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('view', $entity);

        if (! empty($data['group_id']) && ! $event->groups()->whereKey($data['group_id'])->exists()) {
            throw ValidationException::withMessages(['group_id' => __('validation.exists', ['attribute' => 'group'])]);
        }

        $participant = DB::transaction(function () use ($event, $data) {
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            return $event->participants()->create($data + ['position' => (int) $event->participants()->max('position') + 1]);
        });

        return (new EventParticipantResource($participant))->response()->setStatusCode(201);
    }

    public function sync(SaveEventParticipants $request, Campaign $campaign, Event $event): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($event->campaign_id, $campaign->id);
        $this->authorize('update', $event->entity);

        return response()->json([
            'data' => $this->service->save($event, $request->validated()),
        ]);
    }

    public function destroy(Campaign $campaign, Event $event, EventParticipant $participant): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($event->campaign_id, $campaign->id);
        $this->ensureBelongsTo($participant->event_id, $event->id);
        $this->authorize('update', $event->entity);

        DB::transaction(function () use ($event, $participant) {
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $participant->delete();
        });

        return response()->json(null, 204);
    }

    public function storeGroup(StoreEventGroup $request, Campaign $campaign, Event $event): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($event->campaign_id, $campaign->id);
        $this->authorize('update', $event->entity);

        $group = DB::transaction(function () use ($event, $request) {
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            return $event->groups()->create($request->validated() + ['position' => (int) $event->groups()->max('position') + 1]);
        });

        return (new EventGroupResource($group))->response()->setStatusCode(201);
    }

    public function destroyGroup(Campaign $campaign, Event $event, EventGroup $group): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($event->campaign_id, $campaign->id);
        $this->ensureBelongsTo($group->event_id, $event->id);
        $this->authorize('update', $event->entity);

        DB::transaction(function () use ($event, $group) {
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $group->participants()->update(['group_id' => null]);
            $group->delete();
        });

        return response()->json(null, 204);
    }
}
