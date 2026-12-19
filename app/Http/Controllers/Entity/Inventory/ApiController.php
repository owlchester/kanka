<?php

namespace App\Http\Controllers\Entity\Inventory;

use App\Enums\EntityTypeCode;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\EntityType;
use App\Models\Inventory;
use App\Services\Entity\InventoryService;
use App\Services\Entity\InventoryWorkspaceService;
use App\Traits\CampaignAware;
use App\Traits\GuestAuthTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApiController extends Controller
{
    use CampaignAware;
    use GuestAuthTrait;

    public function __construct(
        protected InventoryWorkspaceService $workspace,
        protected InventoryService $inventoryService,
    ) {}

    public function index(Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->campaign($campaign)->authEntityView($entity);
        abort_unless($campaign->enabled('inventories'), 403);

        return response()->json([
            'data' => $this->workspaceFor($campaign, $entity)->payload(),
        ]);
    }

    public function show(Campaign $campaign, Entity $entity, Inventory $inventory): JsonResponse
    {
        $this->campaign($campaign)->authEntityView($entity);
        abort_if($inventory->entity_id !== $entity->id, 404);

        if ($inventory->item_id && (! $inventory->item || ! $inventory->item->entity)) {
            abort(403);
        }

        $service = $this->workspaceFor($campaign, $entity);
        $inventory->load($service->eagerRelations());

        return response()->json([
            'data' => $service->serializeItem($inventory, includeParsedEntry: true),
        ]);
    }

    public function store(Request $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorize('inventory', $entity);

        $validated = $request->validate([
            'name' => 'nullable|string|max:45|required_without:item_id',
            'item_id' => 'nullable|required_without:name',
            'amount' => 'nullable|integer|min:0|max:1000000000',
            'position' => 'nullable|string|max:191',
            'description' => 'nullable|string|max:2000',
            'visibility_id' => 'nullable|integer|exists:visibilities,id',
            'image_uuid' => 'nullable|exists:images,id',
            'is_equipped' => 'nullable|boolean',
            'copy_item_entry' => 'nullable|boolean',
            'price' => 'nullable|string|max:45',
            'weight' => 'nullable|string|max:45',
            'charges' => 'nullable|string|max:45',
        ]);

        if (isset($validated['item_id']) && is_array($validated['item_id'])) {
            $request->validate([
                'item_id.*' => 'integer|exists:items,id',
            ]);
        } elseif (isset($validated['item_id']) && $validated['item_id'] !== '') {
            $request->validate([
                'item_id' => 'integer|exists:items,id',
            ]);
        }

        $service = $this->workspaceFor($campaign, $entity);
        $created = $service->createItems($validated);

        return response()->json([
            'data' => $created->map(fn (Inventory $inv) => $service->serializeItem($inv))->values()->all(),
        ], 201);
    }

    public function update(Request $request, Campaign $campaign, Entity $entity, Inventory $inventory): JsonResponse
    {
        $this->authorize('inventory', $entity);
        abort_if($inventory->entity_id !== $entity->id, 404);

        $validated = $request->validate([
            'name' => 'nullable|string|max:45',
            'item_id' => 'nullable|integer|exists:items,id',
            'amount' => 'nullable|integer|min:0|max:1000000000',
            'position' => 'nullable|string|max:191',
            'description' => 'nullable|string|max:2000',
            'visibility_id' => 'nullable|integer|exists:visibilities,id',
            'image_uuid' => 'nullable|exists:images,id',
            'is_equipped' => 'nullable|boolean',
            'copy_item_entry' => 'nullable|boolean',
            'price' => 'nullable|string|max:45',
            'weight' => 'nullable|string|max:45',
            'charges' => 'nullable|string|max:45',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $effectiveItemId = array_key_exists('item_id', $validated) ? $validated['item_id'] : $inventory->item_id;
        $effectiveName = array_key_exists('name', $validated) ? $validated['name'] : $inventory->name;

        if (empty($effectiveItemId) && mb_trim((string) $effectiveName) === '') {
            return response()->json([
                'message' => __('validation.required_without', ['attribute' => 'name', 'values' => 'item_id']),
                'errors' => [
                    'name' => [__('validation.required_without', ['attribute' => 'name', 'values' => 'item_id'])],
                ],
            ], 422);
        }

        $service = $this->workspaceFor($campaign, $entity);
        $updated = $service->updateItem($inventory, $validated);

        return response()->json([
            'data' => $service->serializeItem($updated, includeParsedEntry: true),
        ]);
    }

    public function destroy(Campaign $campaign, Entity $entity, Inventory $inventory): JsonResponse
    {
        $this->authorize('inventory', $entity);
        abort_if($inventory->entity_id !== $entity->id, 404);

        $inventory->delete();

        return response()->json(null, 204);
    }

    public function reorder(Request $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorize('inventory', $entity);

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer',
            'items.*.position' => 'nullable|string|max:191',
            'items.*.sort_order' => 'required|integer|min:0',
        ]);

        $this->workspaceFor($campaign, $entity)->reorder($validated['items']);

        return response()->json(['success' => true]);
    }

    public function bulk(Request $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorize('inventory', $entity);

        $validated = $request->validate([
            'action' => ['required', Rule::in(['delete', 'move', 'equip', 'unequip', 'visibility'])],
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'position' => 'nullable|string|max:191',
            'visibility_id' => 'nullable|integer|exists:visibilities,id',
        ]);

        $result = $this->workspaceFor($campaign, $entity)->bulkAction($validated);

        return response()->json(['data' => $result]);
    }

    public function transfer(Request $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorize('inventory', $entity);

        $validated = $request->validate([
            'target_entity_id' => 'required|integer|exists:entities,id',
            'target_position' => 'nullable|string|max:191',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer',
            'items.*.amount' => 'required|integer|min:1|max:1000000000',
        ]);

        /** @var Entity $target */
        $target = Entity::where('campaign_id', $campaign->id)
            ->findOrFail((int) $validated['target_entity_id']);

        abort_if($target->id === $entity->id, 422, 'Cannot transfer items to the same entity.');
        $this->authorize('inventory', $target);

        $result = $this->workspaceFor($campaign, $entity)->transfer(
            $target,
            $validated['target_position'] ?? null,
            $validated['items']
        );

        return response()->json(['data' => $result]);
    }

    public function promote(Campaign $campaign, Entity $entity, Inventory $inventory): JsonResponse
    {
        $this->authorize('inventory', $entity);
        abort_if($inventory->entity_id !== $entity->id, 404);
        abort_if($inventory->item_id !== null, 422, 'Inventory entry is already linked to an item.');

        $itemType = EntityType::findOrFail(EntityTypeCode::Item->id());
        $this->authorize('create', [$itemType, $campaign]);

        $service = $this->workspaceFor($campaign, $entity);
        $promoted = $service->promoteToItem($inventory);

        return response()->json([
            'data' => $service->serializeItem($promoted, includeParsedEntry: true),
        ]);
    }

    public function renameSection(Request $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorize('inventory', $entity);

        $validated = $request->validate([
            'from' => 'nullable|string|max:191',
            'to' => 'nullable|string|max:191',
        ]);

        $updated = $this->workspaceFor($campaign, $entity)->renameSection(
            $validated['from'] ?? null,
            $validated['to'] ?? null
        );

        return response()->json([
            'data' => [
                'updated' => $updated,
                'to' => mb_trim((string) ($validated['to'] ?? '')),
            ],
        ]);
    }

    public function deleteSection(Request $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorize('inventory', $entity);

        $validated = $request->validate([
            'position' => 'nullable|string|max:191',
        ]);

        $deleted = $this->workspaceFor($campaign, $entity)->deleteSection($validated['position'] ?? null);

        return response()->json([
            'data' => [
                'deleted' => $deleted,
            ],
        ]);
    }

    public function generate(Request $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorize('inventory', $entity);

        $validated = $request->validate([
            'item_amount' => 'required|integer|between:1,100',
            'tags' => 'nullable|array',
            'tags.*' => 'integer|distinct|exists:tags,id',
            'match_all' => 'nullable|boolean',
            'amount_min' => 'nullable|integer|min:1|max:1000000',
            'amount_max' => 'nullable|integer|min:1|max:1000000|gte:amount_min',
            'position' => 'nullable|string|max:191',
            'replace' => 'nullable|boolean',
            'preview' => 'nullable|boolean',
        ]);

        $generator = $this->inventoryService->campaign($campaign)->entity($entity);

        if (! empty($validated['preview'])) {
            $rolled = $generator->roll($validated);

            return response()->json([
                'data' => [
                    'preview' => $generator->formatPreview($rolled),
                ],
            ]);
        }

        $created = $generator->generate($validated);
        $service = $this->workspaceFor($campaign, $entity);

        if (! empty($validated['replace'])) {
            return response()->json([
                'data' => [
                    'replaced' => true,
                    'items' => $service->payload()['items'],
                ],
            ]);
        }

        $created->load($service->eagerRelations());

        return response()->json([
            'data' => [
                'replaced' => false,
                'items' => $created->map(fn (Inventory $inv) => $service->serializeItem($inv))->values()->all(),
            ],
        ]);
    }

    public function copy(Request $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorize('inventory', $entity);

        $validated = $request->validate([
            'entity_id' => 'required|integer|exists:entities,id',
            'replace' => 'nullable|boolean',
        ]);

        /** @var Entity $source */
        $source = Entity::where('campaign_id', $campaign->id)
            ->findOrFail((int) $validated['entity_id']);

        $this->authorize('view', $source);

        $service = $this->workspaceFor($campaign, $entity);
        $copied = $service->copyFromEntity($source, ! empty($validated['replace']));

        if (! empty($validated['replace'])) {
            return response()->json([
                'data' => [
                    'replaced' => true,
                    'items' => $service->payload()['items'],
                ],
            ]);
        }

        return response()->json([
            'data' => [
                'replaced' => false,
                'items' => $copied->map(fn (Inventory $inv) => $service->serializeItem($inv))->values()->all(),
            ],
        ]);
    }

    protected function workspaceFor(Campaign $campaign, Entity $entity): InventoryWorkspaceService
    {
        $service = $this->workspace->campaign($campaign)->entity($entity);
        if (auth()->check()) {
            $service->user(auth()->user());
        }

        return $service;
    }
}
