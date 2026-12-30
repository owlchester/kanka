<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\StoreAttribute as Request;
use App\Http\Resources\AttributeResource as Resource;
use App\Models\Attribute;
use App\Models\Campaign;
use App\Models\Entity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EntityAttributeApiController extends ApiController
{
    /**
     * @return AnonymousResourceCollection
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign, Entity $entity)
    {
        $this->authorize('access', $campaign);
        $this->authorize('view', $entity);

        return Resource::collection($entity->attributes()->with('entity')->get());
    }

    /**
     * @return resource
     */
    public function show(Campaign $campaign, Entity $entity, Attribute $attribute)
    {
        $this->authorize('access', $campaign);
        $this->authorize('view', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($attribute->entity_id, $entity->id);

        return new Resource($attribute);
    }

    /**
     * @return resource
     *
     * @throws AuthorizationException
     */
    public function store(Request $request, Campaign $campaign, Entity $entity)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $entity);
        $data = $request->validated();
        $data['entity_id'] = $entity->id;
        $model = Attribute::create($data);

        return new Resource($model);
    }

    /**
     * @return resource
     */
    public function update(Request $request, Campaign $campaign, Entity $entity, Attribute $attribute)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($attribute->entity_id, $entity->id);
        $attribute->update($request->validated());

        return new Resource($attribute);
    }

    /**
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(Campaign $campaign, Entity $entity, Attribute $attribute)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($attribute->entity_id, $entity->id);
        $attribute->delete();

        return response()->json(null, 204);
    }
}
