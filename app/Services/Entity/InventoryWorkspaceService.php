<?php

namespace App\Services\Entity;

use App\Enums\EntityTypeCode;
use App\Enums\Visibility;
use App\Models\Entity;
use App\Models\EntityType;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Tag;
use App\Services\Images\Avatar;
use App\Traits\CampaignAware;
use App\Traits\EntityAware;
use App\Traits\UserAware;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryWorkspaceService
{
    use CampaignAware;
    use EntityAware;
    use UserAware;

    public function __construct(
        protected StandardEntityCreationService $entityCreationService,
        protected InventoryService $inventoryService,
    ) {}

    public function payload(): array
    {
        $items = $this->entity->inventories()
            ->with($this->eagerRelations())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(fn (Inventory $inv) => ! $inv->item_id || ($inv->item && $inv->item->entity))
            ->values();

        $canManage = $this->user?->can('inventory', $this->entity) ?? false;
        $itemType = EntityType::find(EntityTypeCode::Item->id());
        $canCreateItem = $itemType && ($this->user?->can('create', [$itemType, $this->campaign]) ?? false);

        $visibilities = [];
        if ($canManage && $this->user) {
            $sample = new Inventory(['created_by' => $this->user->id]);
            foreach ($sample->visibilityOptions() as $value => $label) {
                $visibilities[] = [
                    'value' => (int) $value,
                    'label' => $label,
                ];
            }
        }

        $positions = $canManage
            ? Inventory::positionList($this->campaign)
                ->pluck('position')
                ->filter(fn ($pos) => filled($pos))
                ->values()
                ->all()
            : [];

        return [
            'items' => $items->map(fn (Inventory $inv) => $this->serializeItem($inv, includeParsedEntry: false, canManage: $canManage))->values()->all(),
            'positions' => $positions,
            'meta' => [
                'campaign_id' => $this->campaign->id,
                'user_id' => $this->user?->id,
                'entity_id' => $this->entity->id,
                'entity_name' => $this->entity->name,
                'entity_image' => $canManage ? $this->transferEntity($this->entity)['image'] : null,
                'is_location' => $this->entity->isLocation(),
                'can_manage' => $canManage,
                'can_create_item' => $canCreateItem,
                'is_authenticated' => $this->user !== null,
                'visibilities' => $visibilities,
            ],
            'urls' => [
                'base' => route('entities.inventory.api.index', [$this->campaign, $this->entity]),
                'reorder' => route('entities.inventory.api.reorder', [$this->campaign, $this->entity]),
                'bulk' => route('entities.inventory.api.bulk', [$this->campaign, $this->entity]),
                'transfer' => route('entities.inventory.api.transfer', [$this->campaign, $this->entity]),
                'transfer_preview' => route('entities.inventory.api.transfer.preview', [$this->campaign, $this->entity]),
                'sections_rename' => route('entities.inventory.api.sections.rename', [$this->campaign, $this->entity]),
                'sections_delete' => route('entities.inventory.api.sections.delete', [$this->campaign, $this->entity]),
                'generate' => route('entities.inventory.api.generate', [$this->campaign, $this->entity]),
                'copy' => route('entities.inventory.api.copy', [$this->campaign, $this->entity]),
                'paste_preview' => route('entities.inventory.api.paste.preview', [$this->campaign, $this->entity]),
                'paste' => route('entities.inventory.api.paste', [$this->campaign, $this->entity]),
                'search_items' => route('search-list', [$this->campaign, EntityTypeCode::Item->id()]),
                'search_entities' => route('search.live', $this->campaign),
                'search_images' => route('images.find', $this->campaign),
                'search_tags' => route('search-list', [$this->campaign, EntityTypeCode::Tag->id()]),
                'legacy_create' => route('entities.inventories.create', [$this->campaign, $this->entity]),
                'inventory_url' => route('entities.inventory', [$this->campaign, $this->entity]),
                'docs' => 'https://docs.kanka.io/en/latest/features/inventory.html',
            ],
            'i18n' => array_merge(__('entities/inventories'), [
                'learn_more' => __('general.learn-more'),
                'copy_action' => __('crud.actions.copy'),
            ]),
        ];
    }

    public function serializeItem(Inventory $inventory, bool $includeParsedEntry = false, ?bool $canManage = null): array
    {
        $canManage ??= $this->user?->can('inventory', $this->entity) ?? false;
        $visibilityValue = $inventory->visibility_id instanceof Visibility
            ? $inventory->visibility_id->value
            : (int) ($inventory->visibility_id ?? Visibility::All->value);

        $item = $inventory->item;
        $itemEntity = $item?->entity;

        $visibilityOptions = [];
        if ($canManage && $this->user) {
            foreach ($inventory->visibilityOptions() as $value => $label) {
                $visibilityOptions[] = [
                    'value' => (int) $value,
                    'label' => $label,
                ];
            }
        }

        $parsedEntry = null;
        if ($includeParsedEntry && $itemEntity) {
            $parsedEntry = $itemEntity->parsedEntry();
        }

        return [
            'id' => $inventory->id,
            'entity_id' => $inventory->entity_id,
            'item_id' => $inventory->item_id,
            'name' => $inventory->name ?? '',
            'display_name' => $inventory->itemName(),
            'amount' => (int) ($inventory->amount ?? 1),
            'position' => $inventory->position ?? '',
            'sort_order' => (int) ($inventory->sort_order ?? 0),
            'description' => $inventory->description ?? '',
            'copy_item_entry' => (bool) $inventory->copy_item_entry,
            'is_equipped' => (bool) $inventory->is_equipped,
            'visibility_id' => $visibilityValue,
            'visibility' => [
                'value' => $visibilityValue,
                'label' => $inventory->visibilityName(),
                'icon' => $inventory->visibilityIcon(),
                'is_all' => $inventory->isVisibleAll(),
            ],
            'visibility_options' => $visibilityOptions,
            'image_uuid' => $inventory->image_uuid,
            'image_url' => $inventory->effectiveImageUrl(192),
            'thumb_url' => $inventory->effectiveImageUrl(96),
            'price' => $inventory->price ?? '',
            'weight' => $inventory->weight ?? '',
            'charges' => $inventory->charges ?? '',
            'effective_price' => $inventory->effectivePrice(),
            'effective_weight' => $inventory->effectiveWeight(),
            'effective_size' => $inventory->effectiveSize(),
            'promote_private' => $canManage && ! $inventory->item_id && $this->privateOnPromotion($inventory),
            'has_item_entry' => $itemEntity !== null && filled($itemEntity->entry),
            'parsed_entry' => $parsedEntry,
            'item' => $item && $itemEntity ? [
                'id' => $item->id,
                'entity_id' => $itemEntity->id,
                'name' => $itemEntity->name,
                'url' => $itemEntity->url(),
                'tooltip_url' => route('entities.tooltip', [$this->campaign, $itemEntity]),
                'type' => $itemEntity->type,
                'price' => $item->price,
                'size' => $item->size,
                'weight' => $item->weight,
                'image' => $itemEntity->hasImage() ? Avatar::for($itemEntity)->size(96)->thumbnail() : null,
                'tags' => $itemEntity->tags
                    ->filter(fn (Tag $tag) => $tag->entity !== null)
                    ->map(fn (Tag $tag) => [
                        'id' => $tag->id,
                        'name' => $tag->entity->name,
                        'shortname' => $tag->shortname(),
                        'colour' => $tag->colour,
                        'colour_style' => $tag->hasColour() ? $tag->colourStyle() : '',
                        'url' => $tag->entity->url(),
                    ])
                    ->values()
                    ->all(),
            ] : null,
        ];
    }

    /**
     * @return Collection<int, Inventory>
     */
    public function createItems(array $validated): Collection
    {
        $position = $this->normalizePosition($validated['position'] ?? null);
        $nextOrder = $this->nextSortOrder($position);

        $baseAttributes = [
            'entity_id' => $this->entity->id,
            'amount' => max(0, (int) ($validated['amount'] ?? 1)),
            'position' => $position,
            'description' => $validated['description'] ?? null,
            'visibility_id' => $validated['visibility_id'] ?? $this->campaign->defaultVisibility()->value,
            'is_equipped' => (bool) ($validated['is_equipped'] ?? false),
            'copy_item_entry' => (bool) ($validated['copy_item_entry'] ?? false),
            'image_uuid' => filled($validated['image_uuid'] ?? null) ? $validated['image_uuid'] : null,
            'price' => filled($validated['price'] ?? null) ? $validated['price'] : null,
            'weight' => filled($validated['weight'] ?? null) ? $validated['weight'] : null,
            'charges' => filled($validated['charges'] ?? null) ? $validated['charges'] : null,
        ];

        $itemIds = $validated['item_id'] ?? null;
        if (is_array($itemIds) && $itemIds !== []) {
            $validItems = Item::query()
                ->where('campaign_id', $this->campaign->id)
                ->whereIn('id', $itemIds)
                ->whereHas('entity')
                ->get()
                ->keyBy('id');

            $created = new Collection;
            foreach ($itemIds as $itemId) {
                $item = $validItems->get((int) $itemId);
                if (! $item) {
                    continue;
                }
                $nextOrder++;
                $inventory = Inventory::create(array_merge($baseAttributes, [
                    'item_id' => $item->id,
                    'name' => count($itemIds) === 1 && filled($validated['name'] ?? null) ? $validated['name'] : null,
                    'sort_order' => $nextOrder,
                ]));
                $inventory->load($this->eagerRelations());
                $created->push($inventory);
            }

            return $created;
        }

        if (is_numeric($itemIds)) {
            $item = Item::query()
                ->where('campaign_id', $this->campaign->id)
                ->where('id', (int) $itemIds)
                ->whereHas('entity')
                ->firstOrFail();

            $inventory = Inventory::create(array_merge($baseAttributes, [
                'item_id' => $item->id,
                'name' => filled($validated['name'] ?? null) ? $validated['name'] : null,
                'sort_order' => $nextOrder + 1,
            ]));
            $inventory->load($this->eagerRelations());

            return new Collection([$inventory]);
        }

        $inventory = Inventory::create(array_merge($baseAttributes, [
            'item_id' => null,
            'name' => $validated['name'],
            'sort_order' => $nextOrder + 1,
        ]));
        $inventory->load($this->eagerRelations());

        return new Collection([$inventory]);
    }

    public function previewPaste(array $names): array
    {
        $keys = array_unique(array_map(mb_strtolower(...), $names));
        $objects = $this->pasteObjects()
            ->where(fn ($query) => $query
                ->whereIn('entities.name', $names)
                ->orWhereIn(DB::raw('lower(entities.name)'), $keys))
            ->orderBy('entities.id')
            ->get(['id', 'name', 'entity_id', 'campaign_id', 'type_id'])
            ->groupBy(fn (Entity $object) => mb_strtolower($object->name));

        return array_map(fn (string $name) => [
            'name' => $name,
            'objects' => $objects->get(mb_strtolower($name), collect())
                ->map(fn (Entity $object) => [
                    'id' => (int) $object->entity_id,
                    'name' => $object->name,
                    'url' => route('entities.show', [$this->campaign, $object]),
                ])
                ->all(),
        ], $names);
    }

    /** @return Collection<int, Inventory> */
    public function pasteItems(array $items, ?string $position): Collection
    {
        return DB::transaction(function () use ($items, $position): Collection {
            Entity::whereKey($this->entity->id)->lockForUpdate()->firstOrFail();

            $objectIds = array_unique(array_filter(array_column($items, 'item_id')));
            $objects = $this->pasteObjects()->whereIntegerInRaw('entities.entity_id', $objectIds)
                ->pluck('entities.entity_id')->flip();

            $position = $this->normalizePosition($position);
            $visibility = $this->campaign->defaultVisibility()->value;
            $timestamp = now();
            $lastId = (int) Inventory::withoutGlobalScopes()
                ->where('entity_id', $this->entity->id)
                ->max('id');
            $sortOrder = $this->nextSortOrder($position);

            $rows = [];
            foreach ($items as $index => $item) {
                $itemId = $item['item_id'] ?? null;
                if ($itemId !== null && ! $objects->has($itemId)) {
                    throw ValidationException::withMessages([
                        "items.$index.item_id" => __('entities/inventories.workspace.paste.object_unavailable'),
                    ]);
                }

                $name = $itemId === null ? mb_trim(strip_tags($item['name'])) : null;
                if ($name === '') {
                    throw ValidationException::withMessages([
                        "items.$index.name" => __('validation.required', ['attribute' => __('entities/inventories.fields.name')]),
                    ]);
                }
                if ($name !== null && mb_strlen($name) > 45) {
                    throw ValidationException::withMessages([
                        "items.$index.name" => __('entities/inventories.workspace.paste.custom_name_length', ['name' => $name]),
                    ]);
                }

                $rows[] = [
                    'entity_id' => $this->entity->id,
                    'item_id' => $itemId,
                    'name' => $name,
                    'amount' => (int) $item['amount'],
                    'position' => $position,
                    'visibility_id' => $visibility,
                    'created_by' => $this->user?->id,
                    'sort_order' => ++$sortOrder,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            Inventory::insert($rows);
            $this->entity->touchQuietly();

            $userId = $this->user?->id;

            return $this->entity->inventories()
                ->where('id', '>', $lastId)
                ->when($userId !== null, fn ($query) => $query->where('created_by', $userId))
                ->with($this->eagerRelations())
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        });
    }

    /** @return Builder<Entity> */
    protected function pasteObjects(): Builder
    {
        return Entity::query()
            ->whereBelongsTo($this->campaign)
            ->where('entities.type_id', EntityTypeCode::Item->id())
            ->whereHasMorph('child', [Item::class], fn ($query) => $query->whereBelongsTo($this->campaign));
    }

    public function updateItem(Inventory $inventory, array $validated): Inventory
    {
        $payload = [];

        foreach (['name', 'description', 'price', 'weight', 'charges'] as $textField) {
            if (array_key_exists($textField, $validated)) {
                $payload[$textField] = $validated[$textField] === '' ? null : $validated[$textField];
            }
        }

        if (array_key_exists('amount', $validated)) {
            $payload['amount'] = max(0, (int) $validated['amount']);
        }
        if (array_key_exists('sort_order', $validated)) {
            $payload['sort_order'] = max(0, (int) $validated['sort_order']);
        }
        if (array_key_exists('position', $validated)) {
            $payload['position'] = $this->normalizePosition($validated['position']);
        }
        if (array_key_exists('is_equipped', $validated)) {
            $payload['is_equipped'] = (bool) $validated['is_equipped'];
        }
        if (array_key_exists('copy_item_entry', $validated)) {
            $payload['copy_item_entry'] = (bool) $validated['copy_item_entry'];
        }
        if (array_key_exists('visibility_id', $validated) && $validated['visibility_id'] !== null) {
            $payload['visibility_id'] = (int) $validated['visibility_id'];
        }
        if (array_key_exists('image_uuid', $validated)) {
            $payload['image_uuid'] = filled($validated['image_uuid']) ? $validated['image_uuid'] : null;
        }
        if (array_key_exists('item_id', $validated)) {
            if (filled($validated['item_id'])) {
                $item = Item::query()
                    ->where('campaign_id', $this->campaign->id)
                    ->where('id', (int) $validated['item_id'])
                    ->whereHas('entity')
                    ->firstOrFail();
                $payload['item_id'] = $item->id;
            } else {
                $payload['item_id'] = null;
            }
        }

        $inventory->update($payload);
        $inventory->refresh();
        $inventory->load($this->eagerRelations());

        return $inventory;
    }

    public function reorder(array $orderedItems): void
    {
        DB::transaction(function () use ($orderedItems): void {
            foreach ($orderedItems as $entry) {
                Inventory::where('id', (int) $entry['id'])
                    ->where('entity_id', $this->entity->id)
                    ->update([
                        'position' => $this->normalizePosition($entry['position'] ?? null),
                        'sort_order' => max(0, (int) $entry['sort_order']),
                    ]);
            }

            $this->entity->touchQuietly();
        });
    }

    public function renameSection(?string $from, ?string $to): int
    {
        $fromPos = $this->normalizePosition($from);
        $toPos = $this->normalizePosition($to);

        $query = Inventory::where('entity_id', $this->entity->id);
        if ($fromPos === null) {
            $query->where(fn ($q) => $q->whereNull('position')->orWhere('position', ''));
        } else {
            $query->where('position', $fromPos);
        }

        $updated = $query->update(['position' => $toPos]);
        if ($updated > 0) {
            $this->entity->touchQuietly();
        }

        return $updated;
    }

    public function deleteSection(?string $position): int
    {
        $pos = $this->normalizePosition($position);

        $query = Inventory::where('entity_id', $this->entity->id);
        if ($pos === null) {
            $query->where(fn ($q) => $q->whereNull('position')->orWhere('position', ''));
        } else {
            $query->where('position', $pos);
        }

        $deleted = $query->delete();
        if ($deleted > 0) {
            $this->entity->touchQuietly();
        }

        return $deleted;
    }

    public function bulkAction(array $validated): array
    {
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $action = $validated['action'];

        $models = Inventory::where('entity_id', $this->entity->id)
            ->whereIn('id', $ids)
            ->with($this->eagerRelations())
            ->get();

        if ($models->isEmpty()) {
            return ['deleted_ids' => [], 'items' => []];
        }

        if ($action === 'delete') {
            $deletedIds = $models->pluck('id')->all();
            Inventory::where('entity_id', $this->entity->id)
                ->whereIn('id', $deletedIds)
                ->delete();
            $this->entity->touchQuietly();

            return ['deleted_ids' => $deletedIds, 'items' => []];
        }

        DB::transaction(function () use ($models, $action, $validated): void {
            foreach ($models as $model) {
                if ($action === 'move') {
                    $model->position = $this->normalizePosition($validated['position'] ?? null);
                    $model->saveQuietly();
                } elseif ($action === 'equip') {
                    $model->is_equipped = true;
                    $model->saveQuietly();
                } elseif ($action === 'unequip') {
                    $model->is_equipped = false;
                    $model->saveQuietly();
                } elseif ($action === 'visibility' && isset($validated['visibility_id'])) {
                    $allowedValues = array_keys($model->visibilityOptions());
                    $requested = (int) $validated['visibility_id'];
                    if (in_array($requested, $allowedValues, true)) {
                        $model->visibility_id = Visibility::from($requested);
                        $model->saveQuietly();
                    }
                }
            }

            $this->entity->touchQuietly();
        });

        $refreshed = Inventory::where('entity_id', $this->entity->id)
            ->whereIn('id', $models->pluck('id')->all())
            ->with($this->eagerRelations())
            ->get();

        return [
            'deleted_ids' => [],
            'items' => $refreshed->map(fn (Inventory $inv) => $this->serializeItem($inv))->values()->all(),
        ];
    }

    public function previewTransfer(Entity $target, ?string $targetPosition, array $entries): array
    {
        $plan = $this->planTransfer($target, $targetPosition, $entries);

        return [
            'source' => $this->transferEntity($this->entity),
            'target' => $this->transferEntity($target),
            'positions' => $plan['positions'],
            'items' => array_values($plan['items']),
            'version' => $plan['version'],
        ];
    }

    public function transfer(Entity $target, ?string $targetPosition, array $entries, ?string $previewVersion = null): array
    {
        [$updatedIds, $removedIds] = DB::transaction(function () use ($target, $targetPosition, $entries, $previewVersion): array {
            $entities = Entity::whereKey([$this->entity->id, $target->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);
            abort_if($entities->count() !== 2, 404);

            $plan = $this->planTransfer($target, $targetPosition, $entries, lock: true);
            abort_if(
                $previewVersion !== null && $previewVersion !== $plan['version'],
                409,
                __('entities/inventories.workspace.transfer_modal.changed'),
            );

            $movedIds = [];
            foreach ($plan['destinations'] as $destination) {
                $stack = $destination['stack'];
                if ($stack === null) {
                    $firstId = $destination['first_source_id'];
                    $firstSource = $plan['sources']->get($firstId);
                    if ($plan['items'][$firstId]['source_removed']) {
                        $stack = $firstSource;
                        $movedIds[] = $firstId;
                    } else {
                        $stack = $firstSource->replicate();
                    }

                    $stack->entity_id = $target->id;
                    $stack->position = $plan['position'];
                    $stack->is_equipped = false;
                    $stack->sort_order = ++$plan['sort_order'];
                }
                $stack->amount = $destination['amount'];
                $stack->saveQuietly();
            }

            $updatedIds = [];
            $removedIds = [];
            foreach ($plan['items'] as $id => $item) {
                if ($item['source_removed']) {
                    $removedIds[] = $id;

                    continue;
                }

                $source = $plan['sources']->get($id);
                $source->amount = $item['source_remaining'];
                $source->saveQuietly();
                $updatedIds[] = $id;
            }

            $deletedIds = array_diff($removedIds, $movedIds);
            if ($deletedIds !== []) {
                Inventory::where('entity_id', $this->entity->id)->whereKey($deletedIds)->delete();
            }

            $this->entity->touchQuietly();
            $target->touchQuietly();

            return [$updatedIds, $removedIds];
        }, attempts: 3);

        $updated = $updatedIds === []
            ? []
            : Inventory::where('entity_id', $this->entity->id)
                ->whereKey($updatedIds)
                ->with($this->eagerRelations())
                ->get()
                ->map(fn (Inventory $inv) => $this->serializeItem($inv))
                ->values()
                ->all();

        return [
            'transferred_count' => count($updatedIds) + count($removedIds),
            'target' => $this->transferEntity($target),
            'updated' => $updated,
            'removed_ids' => $removedIds,
        ];
    }

    protected function planTransfer(Entity $target, ?string $targetPosition, array $entries, bool $lock = false): array
    {
        $position = $this->normalizePosition($targetPosition);
        $quantities = array_column($entries, 'amount', 'id');
        $sources = Inventory::where('entity_id', $this->entity->id)
            ->whereKey(array_keys($quantities))
            ->where(fn ($query) => $query->whereNull('item_id')->orWhereHas('item.entity'))
            ->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get()
            ->keyBy('id');

        abort_if($sources->count() !== count($quantities), 409, __('entities/inventories.workspace.transfer_modal.changed'));

        $targetItems = Inventory::where('entity_id', $target->id)
            ->where(fn ($query) => $query->whereNull('item_id')->orWhereHas('item.entity'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get();
        $byStack = [];
        $positions = [];
        $sortOrder = 0;
        foreach ($targetItems as $item) {
            $itemPosition = $this->normalizePosition($item->position);
            if ($itemPosition !== null) {
                $positions[] = $itemPosition;
            }
            if ($itemPosition === $position) {
                $sortOrder = max($sortOrder, $item->sort_order);
                if (! $item->is_equipped) {
                    $byStack[$this->transferStackKey($item)] ??= $item;
                }
            }
        }

        $destinations = [];
        $items = [];
        $stackKeys = [];
        foreach ($sources as $id => $source) {
            $before = $source->amount ?? 1;
            $amount = (int) $quantities[$id];
            abort_if(
                $amount > $before || ($amount === 0 && $before !== 0),
                409,
                __('entities/inventories.workspace.transfer_modal.changed'),
            );

            $stackKey = $this->transferStackKey($source);
            $destination = $byStack[$stackKey] ?? null;
            $destinations[$stackKey] ??= [
                'stack' => $destination,
                'first_source_id' => $id,
                'before' => $destination === null ? 0 : ($destination->amount ?? 1),
                'amount' => $destination === null ? 0 : ($destination->amount ?? 1),
                'stack_count' => (int) ($destination !== null),
            ];
            $destinations[$stackKey]['amount'] += $amount;
            $destinations[$stackKey]['stack_count']++;
            abort_if(
                $destinations[$stackKey]['amount'] > 4294967295,
                422,
                __('entities/inventories.workspace.transfer_modal.quantity_limit'),
            );

            $stackKeys[$id] = $stackKey;
            $items[$id] = [
                'id' => $id,
                'source_amount' => $before,
                'amount' => $amount,
                'source_remaining' => $before - $amount,
                'source_removed' => $before === $amount,
            ];
        }

        $targetIds = [];
        foreach ($items as $id => &$item) {
            $destination = $destinations[$stackKeys[$id]];
            $item['target_before'] = $destination['before'];
            $item['target_after'] = $destination['amount'];
            $item['merged'] = $destination['stack_count'] > 1;
            $targetIds[$id] = $destination['stack']?->id;
        }
        unset($item);

        return [
            'position' => $position,
            'positions' => array_values(collect($positions)->unique(fn (string $pos) => mb_strtolower($pos))->sort(SORT_NATURAL | SORT_FLAG_CASE)->all()),
            'sort_order' => $sortOrder,
            'sources' => $sources,
            'destinations' => $destinations,
            'items' => $items,
            'version' => hash('sha256', serialize([$target->id, $position, $items, $stackKeys, $targetIds])),
        ];
    }

    protected function transferEntity(Entity $entity): array
    {
        $entity->loadMissing('image');

        return [
            'id' => $entity->id,
            'name' => $entity->name,
            'image' => Avatar::for($entity)->size(96)->thumbnail() ?: null,
            'url' => route('entities.inventory', [$this->campaign, $entity]),
        ];
    }

    private function privateOnPromotion(Inventory $inventory): bool
    {
        return $this->entity->is_private || $this->campaign->entity_visibility || ! $inventory->isVisibleAll();
    }

    public function promoteToItem(Inventory $inventory, bool $includeDescription): Inventory
    {
        $itemType = EntityType::findOrFail(EntityTypeCode::Item->id());

        return DB::transaction(function () use ($inventory, $itemType, $includeDescription): Inventory {
            $inventory = $this->entity->inventories()->whereKey($inventory->id)->lockForUpdate()->firstOrFail();
            abort_if($inventory->item_id !== null, 422, __('entities/inventories.workspace.inspector.already_linked'));

            $data = [
                'name' => $inventory->itemName(),
                'price' => $inventory->price,
                'weight' => $inventory->weight,
                'image_uuid' => $inventory->image_uuid,
                'is_private' => $this->privateOnPromotion($inventory),
            ];

            /** @var Item $item */
            $item = $this->entityCreationService
                ->campaign($this->campaign)
                ->user($this->user)
                ->entityType($itemType)
                ->create($data);

            $hasDescription = $includeDescription && filled($inventory->description);
            if ($hasDescription && $item->entity) {
                $item->entity->entry = '<p>' . nl2br(e($inventory->description)) . '</p>';
                $item->entity->save();
            }

            $inventory->item_id = $item->id;
            $inventory->name = null;
            $inventory->price = null;
            $inventory->weight = null;
            $inventory->image_uuid = null;
            if ($hasDescription) {
                $inventory->copy_item_entry = true;
            }
            $inventory->save();
            $inventory->load($this->eagerRelations());

            return $inventory;
        });
    }

    /**
     * @return Collection<int, Inventory>
     */
    public function copyFromEntity(Entity $source, bool $replace = false): Collection
    {
        return DB::transaction(function () use ($source, $replace): Collection {
            $sourceItems = $source->inventories()
                ->with('item.entity')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->filter(fn (Inventory $row) => ! $row->item_id || $row->item?->entity);

            if ($replace) {
                if ($sourceItems->isEmpty() || $source->is($this->entity)) {
                    throw ValidationException::withMessages([
                        'entity_id' => __('entities/inventories.workspace.copy_modal.empty_replace'),
                    ]);
                }
                Inventory::where('entity_id', $this->entity->id)->delete();
            }

            $nextOrder = (int) Inventory::where('entity_id', $this->entity->id)->max('sort_order');
            $created = new Collection;

            foreach ($sourceItems as $old) {
                $nextOrder++;
                $copy = $old->replicate(['entity_id']);
                $copy->entity_id = $this->entity->id;
                $copy->created_by = $this->user?->id;
                $copy->sort_order = $nextOrder;
                $copy->saveQuietly();
                $created->push($copy);
            }

            $this->entity->touchQuietly();

            if ($created->isEmpty()) {
                return $created;
            }

            return Inventory::where('entity_id', $this->entity->id)
                ->whereIn('id', $created->pluck('id')->all())
                ->with($this->eagerRelations())
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        });
    }

    protected function transferStackKey(Inventory $item): string
    {
        return serialize([
            $item->item_id === null ? null : (int) $item->item_id,
            (string) $item->name,
            (string) $item->description,
            (string) $item->image_uuid,
            (string) $item->price,
            (string) $item->weight,
            (string) $item->charges,
            (bool) $item->copy_item_entry,
            $item->visibility_id ?? Visibility::All,
            in_array($item->visibility_id, [Visibility::Self, Visibility::AdminSelf], true) ? $item->created_by : null,
        ]);
    }

    public function eagerRelations(): array
    {
        return [
            'image',
            'item.entity.image',
            'item.entity.entityType',
            'item.entity.tags.entity',
        ];
    }

    protected function nextSortOrder(?string $position): int
    {
        return (int) Inventory::where('entity_id', $this->entity->id)
            ->when(
                $position === null,
                fn ($q) => $q->where(fn ($sub) => $sub->whereNull('position')->orWhere('position', '')),
                fn ($q) => $q->where('position', $position)
            )
            ->max('sort_order');
    }

    protected function normalizePosition(?string $position): ?string
    {
        if ($position === null) {
            return null;
        }
        $trimmed = mb_trim(strip_tags($position));

        return $trimmed === '' ? null : $trimmed;
    }
}
