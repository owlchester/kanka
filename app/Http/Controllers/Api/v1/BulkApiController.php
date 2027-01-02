<?php

namespace App\Http\Controllers\Api\v1;

use App\Enums\EntityTypeCode;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\EntityType;
use App\Services\BulkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BulkApiController extends ApiController
{
    public function __construct(protected BulkService $bulkService) {}

    public function delete(Request $request, Campaign $campaign): JsonResponse
    {
        $this->authorize('access', $campaign);

        $validated = $request->validate([
            'entities' => 'required|array|min:1',
            'entities.*' => 'integer',
            'entity_type_id' => 'nullable|integer|exists:entity_types,id',
        ]);

        $entityIds = $this->scopedEntityIds($campaign, $validated['entities']);
        $entityType = isset($validated['entity_type_id'])
            ? EntityType::inCampaign($campaign)->findOrFail($validated['entity_type_id'])
            : EntityType::findOrFail(EntityTypeCode::Character->id());

        $count = $this->bulkService
            ->entityType($entityType)
            ->entities($entityIds)
            ->campaign($campaign)
            ->user($request->user())
            ->request($request)
            ->delete();

        return response()->json([
            'success' => true,
            'count' => $count,
        ]);
    }

    public function permissions(Request $request, Campaign $campaign): JsonResponse
    {
        $this->authorize('access', $campaign);

        $validated = $request->validate([
            'entities' => 'required|array|min:1',
            'entities.*' => 'integer',
            'user' => 'nullable|array',
            'role' => 'nullable|array',
            'override' => 'nullable|boolean',
        ]);

        $entityIds = $this->scopedEntityIds($campaign, $validated['entities']);

        $count = $this->bulkService
            ->campaign($campaign)
            ->user($request->user())
            ->entities($entityIds)
            ->permissions(
                $request->only('user', 'role'),
                $request->boolean('override', false)
            );

        return response()->json([
            'success' => true,
            'count' => $count,
        ]);
    }

    public function transform(Request $request, Campaign $campaign): JsonResponse
    {
        $this->authorize('access', $campaign);

        $validated = $request->validate([
            'entities' => 'required|array|min:1',
            'entities.*' => 'integer',
            'target' => 'required|integer|exists:entity_types,id',
        ]);

        $entityIds = $this->scopedEntityIds($campaign, $validated['entities']);
        /** @var EntityType $targetType */
        $targetType = EntityType::inCampaign($campaign)->findOrFail($validated['target']);

        $count = $this->bulkService
            ->entities($entityIds)
            ->campaign($campaign)
            ->user($request->user())
            ->transform($targetType);

        return response()->json([
            'success' => true,
            'count' => $count,
        ]);
    }

    public function templates(Request $request, Campaign $campaign): JsonResponse
    {
        $this->authorize('access', $campaign);

        $validated = $request->validate([
            'entities' => 'required|array|min:1',
            'entities.*' => 'integer',
            'template_id' => 'required',
        ]);

        $entityIds = $this->scopedEntityIds($campaign, $validated['entities']);

        $count = $this->bulkService
            ->campaign($campaign)
            ->user($request->user())
            ->entities($entityIds)
            ->templates($validated['template_id']);

        return response()->json([
            'success' => true,
            'count' => $count,
        ]);
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return array<int, int>
     */
    protected function scopedEntityIds(Campaign $campaign, array $ids): array
    {
        return Entity::where('campaign_id', $campaign->id)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
