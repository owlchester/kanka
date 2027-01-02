<?php

namespace App\Http\Controllers\Api\v1;

use App\Enums\EntityTypeCode;
use App\Http\Requests\UpdateInventory as Request;
use App\Http\Resources\InventoryResource as Resource;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\EntityType;
use App\Models\Inventory;
use App\Services\Entity\InventoryService;
use App\Services\Entity\InventoryWorkspaceService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class EntityInventoryApiController extends ApiController
{
    public function __construct(
        protected InventoryWorkspaceService $workspace,
        protected InventoryService $inventoryService,
    ) {}

    /**
     * @return AnonymousResourceCollection
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign, Entity $entity)
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('view', $entity);

        return Resource::collection($entity->inventories()->paginate());
    }

    /**
     * @return resource
     */
    public function show(Campaign $campaign, Entity $entity, Inventory $inventory)
    {
        $this->authorize('access', $campaign);
        $this->authorize('view', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($inventory->entity_id, $entity->id);

        return new Resource($inventory);
    }

    /**
     * @return resource
     *
     * @throws AuthorizationException
     */
    public function store(Request $request, Campaign $campaign, Entity $entity)
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('update', $entity);
        $data = $request->validated();
        $data['entity_id'] = $entity->id;
        $model = Inventory::create($data);

        return new Resource($model);
    }

    /**
     * @return resource
     */
    public function update(Request $request, Campaign $campaign, Entity $entity, Inventory $inventory)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($inventory->entity_id, $entity->id);
        $data = $request->validated();
        unset($data['entity_id']);
        $inventory->update($data);

        return new Resource($inventory);
    }

    /**
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(
        HttpRequest $request,
        Campaign $campaign,
        Entity $entity,
        Inventory $inventory
    ) {
        $this->authorize('access', $campaign);
        $this->authorize('update', $entity);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensureBelongsTo($inventory->entity_id, $entity->id);
        $inventory->delete();

        return response()->json(null, 204);
    }

    public function reorder(HttpRequest $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorizeInventory($campaign, $entity);

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer',
            'items.*.position' => 'nullable|string|max:191',
            'items.*.sort_order' => 'required|integer|min:0',
        ]);

        $this->workspaceFor($campaign, $entity)->reorder($validated['items']);

        return response()->json(['success' => true]);
    }

    public function bulk(HttpRequest $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorizeInventory($campaign, $entity);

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

    public function previewTransfer(HttpRequest $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        [$target, $validated] = $this->transferInput($request, $campaign, $entity);
        $result = $this->workspaceFor($campaign, $entity)->previewTransfer(
            $target,
            $validated['target_position'] ?? null,
            $validated['items'],
        );

        return response()->json(['data' => $result]);
    }

    public function transfer(HttpRequest $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        [$target, $validated] = $this->transferInput($request, $campaign, $entity);
        $result = $this->workspaceFor($campaign, $entity)->transfer(
            $target,
            $validated['target_position'] ?? null,
            $validated['items'],
            $validated['preview_version'] ?? null,
        );

        return response()->json(['data' => $result]);
    }

    public function promote(HttpRequest $request, Campaign $campaign, Entity $entity, Inventory $inventory): JsonResponse
    {
        $this->authorizeInventory($campaign, $entity);
        $this->ensureBelongsTo($inventory->entity_id, $entity->id);
        $request->validate(['include_description' => 'sometimes|boolean']);

        $itemType = EntityType::findOrFail(EntityTypeCode::Item->id());
        $this->authorize('create', [$itemType, $campaign]);

        $service = $this->workspaceFor($campaign, $entity);
        $promoted = $service->promoteToItem($inventory, $request->boolean('include_description'));

        return response()->json([
            'data' => $service->serializeItem($promoted, includeParsedEntry: true),
        ]);
    }

    public function renameSection(HttpRequest $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorizeInventory($campaign, $entity);

        $validated = $request->validate([
            'from' => 'nullable|string|max:191',
            'to' => 'nullable|string|max:191',
        ]);

        $updated = $this->workspaceFor($campaign, $entity)->renameSection(
            $validated['from'] ?? null,
            $validated['to'] ?? null,
        );

        return response()->json([
            'data' => [
                'updated' => $updated,
                'to' => mb_trim(strip_tags((string) ($validated['to'] ?? ''))),
            ],
        ]);
    }

    public function deleteSection(HttpRequest $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorizeInventory($campaign, $entity);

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

    public function generate(HttpRequest $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorizeInventory($campaign, $entity);

        $validated = $request->validate([
            'item_amount' => 'required_without:preview_items|integer|between:1,100',
            'tags' => 'nullable|array',
            'tags.*' => ['integer', 'distinct', Rule::exists('tags', 'id')->where('campaign_id', $campaign->id)],
            'match_all' => 'nullable|boolean',
            'amount_min' => 'nullable|integer|min:1|max:1000000',
            'amount_max' => 'nullable|integer|min:1|max:1000000|gte:amount_min',
            'position' => 'nullable|string|max:191',
            'replace' => 'nullable|boolean',
            'preview' => 'nullable|boolean',
            'exclude_item_ids' => 'sometimes|array|list|max:100',
            'exclude_item_ids.*' => 'required|integer|min:1|distinct',
            'preview_items' => 'prohibited_if:preview,true|sometimes|array|list|min:1|max:100',
            'preview_items.*' => 'required|array:item_id,amount',
            'preview_items.*.item_id' => 'required|integer|min:1|distinct',
            'preview_items.*.amount' => 'required|integer|between:1,1000000',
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

    public function copy(HttpRequest $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorizeInventory($campaign, $entity);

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

    public function previewPaste(HttpRequest $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorizeInventory($campaign, $entity);

        $validated = $request->validate([
            'names' => 'required|array|list|max:100',
            'names.*' => 'required|string|max:191',
        ]);

        return response()->json([
            'data' => ['matches' => $this->workspaceFor($campaign, $entity)->previewPaste($validated['names'])],
        ]);
    }

    public function paste(HttpRequest $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorizeInventory($campaign, $entity);

        $validated = $request->validate([
            'items' => 'required|array|list|max:100',
            'items.*' => 'required|array:name,amount,item_id',
            'items.*.name' => 'required|string|max:191',
            'items.*.amount' => 'required|integer|min:0|max:1000000000',
            'items.*.item_id' => 'nullable|integer|min:1',
            'position' => 'nullable|string|max:191',
        ]);

        $service = $this->workspaceFor($campaign, $entity);
        $items = $service->pasteItems($validated['items'], $validated['position'] ?? null);

        return response()->json([
            'data' => ['items' => $items->map(fn (Inventory $item) => $service->serializeItem($item, canManage: true))->all()],
        ], 201);
    }

    /** @return array{Entity, array<string, mixed>} */
    protected function transferInput(HttpRequest $request, Campaign $campaign, Entity $entity): array
    {
        $this->authorizeInventory($campaign, $entity);

        $validated = $request->validate([
            'target_entity_id' => 'required|integer|exists:entities,id',
            'target_position' => 'nullable|string|max:191',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|distinct',
            'items.*.amount' => 'required|integer|min:0|max:4294967295',
            'preview_version' => 'nullable|string|size:64',
        ]);

        /** @var Entity $target */
        $target = Entity::where('campaign_id', $campaign->id)
            ->findOrFail((int) $validated['target_entity_id']);

        abort_if($target->id === $entity->id, 422, __('entities/inventories.workspace.transfer_modal.same_entity'));
        $this->authorize('view', $target);
        $this->authorize('inventory', $target);

        return [$target, $validated];
    }

    protected function authorizeInventory(Campaign $campaign, Entity $entity): void
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        abort_unless($campaign->enabled('inventories'), 403);
        $this->authorize('inventory', $entity);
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
