<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\PermissionTestRequest;
use App\Http\Requests\StoreEntityPermission as Request;
use App\Http\Resources\EntityPermissionResource as Resource;
use App\Models\Campaign;
use App\Models\CampaignPermission;
use App\Models\Entity;
use App\Services\Api\ApiPermissionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EntityPermissionApiController extends ApiController
{
    protected ApiPermissionService $apiPermissionService;

    /**
     * Create a new controller instance.
     */
    public function __construct(ApiPermissionService $apiPermissionService)
    {
        $this->apiPermissionService = $apiPermissionService;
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

        return Resource::collection($entity->permissions);
    }

    /**
     * @return resource
     */
    public function show(Campaign $campaign, Entity $entity, CampaignPermission $entityPermission)
    {
        $this->authorize('access', $campaign);
        $this->authorize('view', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($entityPermission->campaign_id, $campaign->id);
        $this->ensureBelongsTo($entityPermission->entity_id, $entity->id);

        return new Resource($entityPermission);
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

        $model = $this->apiPermissionService->saveEntity($request, $entity);

        return Resource::collection($model);
    }

    /**
     * @return resource
     */
    public function update(Request $request, Campaign $campaign, Entity $entity, CampaignPermission $entityPermission)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($entityPermission->campaign_id, $campaign->id);
        $this->ensureBelongsTo($entityPermission->entity_id, $entity->id);
        $entityPermission->update($request->only('access', 'action'));

        return new Resource($entityPermission);
    }

    /**
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(Campaign $campaign, Entity $entity, CampaignPermission $entityPermission)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($entityPermission->campaign_id, $campaign->id);
        $this->ensureBelongsTo($entityPermission->entity_id, $entity->id);
        $entityPermission->delete();

        return response()->json(null, 204);
    }

    /**
     * @return JsonResponse
     */
    public function test(PermissionTestRequest $request, Campaign $campaign)
    {
        $permissionTest = $this->apiPermissionService->entityPermissionTest($request, $campaign);

        return response()->json($permissionTest);
    }
}
