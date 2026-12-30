<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\StoreRelation as Request;
use App\Http\Requests\UpdateRelation as UpdateRequest;
use App\Http\Resources\RelationResource as Resource;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\Relation;
use App\Services\Entity\RelationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EntityRelationApiController extends ApiController
{
    protected RelationService $relationService;

    public function __construct(RelationService $relationService)
    {
        $this->relationService = $relationService;
    }

    /**
     * @return AnonymousResourceCollection
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign, Entity $entity)
    {
        $this->authorize('access', $campaign);
        $this->authorize('view', $entity);

        return Resource::collection($entity->relationships()->has('target')->paginate());
    }

    /**
     * @return resource
     */
    public function show(Campaign $campaign, Entity $entity, Relation $relation)
    {
        $this->authorize('access', $campaign);
        $this->authorize('view', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($relation->campaign_id, $campaign->id);
        $this->ensureBelongsTo($relation->owner_id, $entity->id);

        return new Resource($relation);
    }

    /**
     * @return AnonymousResourceCollection
     *
     * @throws AuthorizationException
     */
    public function store(Request $request, Campaign $campaign, Entity $entity)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $entity);

        $this->relationService->campaign($campaign)->createRelations($request);

        return Resource::collection($entity->relationships()->has('target')->whereIn('target_id', $this->relationService->getEntities())->paginate());
    }

    /**
     * @return resource
     */
    public function update(UpdateRequest $request, Campaign $campaign, Entity $entity, Relation $relation)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($relation->campaign_id, $campaign->id);
        $this->ensureBelongsTo($relation->owner_id, $entity->id);
        $this->relationService->updateRelation($relation, $request->validated(), $request->boolean('unmirror'));

        return new Resource($relation);
    }

    /**
     * @param  Request  $request
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(
        \Illuminate\Http\Request $request,
        Campaign $campaign,
        Entity $entity,
        Relation $relation
    ) {
        $this->authorize('access', $campaign);
        $this->authorize('update', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($relation->campaign_id, $campaign->id);
        $this->ensureBelongsTo($relation->owner_id, $entity->id);
        $relation->delete();

        return response()->json(null, 204);
    }
}
