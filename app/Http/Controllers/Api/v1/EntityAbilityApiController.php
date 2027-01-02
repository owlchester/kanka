<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\StoreEntityAbility as Request;
use App\Http\Resources\EntityAbilityResource as Resource;
use App\Models\Ability;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\EntityAbility;
use App\Services\Abilities\ChargeService;
use App\Services\Abilities\ImportService;
use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;

class EntityAbilityApiController extends ApiController
{
    public function __construct(
        protected ChargeService $chargeService,
        protected ImportService $importService,
    ) {}

    /**
     * @return AnonymousResourceCollection
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign, Entity $entity)
    {
        $this->authorize('access', $campaign);
        $this->authorize('view', $entity);

        return Resource::collection($entity->abilities()->paginate());
    }

    /**
     * @return resource
     */
    public function show(Campaign $campaign, Entity $entity, EntityAbility $entityAbility)
    {
        $this->authorize('access', $campaign);
        $this->authorize('view', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($entityAbility->entity_id, $entity->id);

        return new Resource($entityAbility);
    }

    /**
     * @throws AuthorizationException
     */
    public function store(Request $request, Campaign $campaign, Entity $entity)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $entity);
        $data = $request->validated();
        $data['entity_id'] = $entity->id;
        if (isset($data['abilities']) && is_array($data['abilities'])) {
            $models = new Collection;
            foreach ($data['abilities'] as $abilityId) {
                $ability = Ability::find($abilityId);
                if (! $ability) {
                    continue;
                }
                $data['ability_id'] = $ability->id;
                $models->add(EntityAbility::create($data));
            }

            return Resource::collection($models);
        }

        $model = EntityAbility::create($data);

        return new Resource($model);
    }

    /**
     * @return resource
     */
    public function update(Request $request, Campaign $campaign, Entity $entity, EntityAbility $entityAbility)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($entityAbility->entity_id, $entity->id);
        $entityAbility->update($request->validated());

        return new Resource($entityAbility);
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
        EntityAbility $entityAbility
    ) {
        $this->authorize('access', $campaign);
        $this->authorize('update', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($entityAbility->entity_id, $entity->id);
        $entityAbility->delete();

        return response()->json(null, 204);
    }

    public function useCharges(
        \Illuminate\Http\Request $request,
        Campaign $campaign,
        Entity $entity,
        EntityAbility $entityAbility
    ): JsonResponse {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($entityAbility->entity_id, $entity->id);
        $this->authorize('update', $entity);

        $validated = $request->validate([
            'used' => 'required|integer|min:0',
        ]);

        $success = $this->chargeService
            ->entity($entity)
            ->ability($entityAbility)
            ->use((int) $validated['used']);

        return response()->json([
            'success' => $success,
            'data' => new Resource($entityAbility->refresh()),
        ]);
    }

    public function resetCharges(Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('update', $entity);

        $this->chargeService
            ->entity($entity)
            ->reset();

        return response()->json([
            'success' => true,
            'message' => __('entities/abilities.recharge.success'),
        ]);
    }

    public function import(Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('update', $entity);

        try {
            $count = $this->importService
                ->entity($entity)
                ->import();

            return response()->json([
                'success' => true,
                'count' => $count,
                'message' => trans_choice('entities/abilities.import.success', $count, ['count' => $count]),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => __('entities/abilities.import.errors.' . $e->getMessage()),
            ], 422);
        }
    }
}
