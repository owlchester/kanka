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
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
                'entity_id' => $this->entity->id,
                'entity_name' => $this->entity->name,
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
                'sections_rename' => route('entities.inventory.api.sections.rename', [$this->campaign, $this->entity]),
                'sections_delete' => route('entities.inventory.api.sections.delete', [$this->campaign, $this->entity]),
                'generate' => route('entities.inventory.api.generate', [$this->campaign, $this->entity]),
                'copy' => route('entities.inventory.api.copy', [$this->campaign, $this->entity]),
                'search_items' => route('search-list', [$this->campaign, EntityTypeCode::Item->id()]),
                'search_entities' => route('search.live', $this->campaign),
                'search_images' => route('images.find', $this->campaign),
                'search_tags' => route('search-list', [$this->campaign, EntityTypeCode::Tag->id()]),
                'legacy_create' => route('entities.inventories.create', [$this->campaign, $this->entity]),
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
                'label' => __($inventory->visibilityName()),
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
            'visibility_id' => $validated['visibility_id'] ?? Visibility::All->value,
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

    public function transfer(Entity $target, ?string $targetPosition, array $entries): array
    {
        $normalizedTargetPos = $this->normalizePosition($targetPosition);
        $requestedIds = array_values(array_unique(array_map(fn (array $e) => (int) $e['id'], $entries)));
        $qtyMap = [];
        foreach ($entries as $entry) {
            $qtyMap[(int) $entry['id']] = max(1, (int) $entry['amount']);
        }

        $updatedIds = [];
        $removedIds = [];
        $transferredCount = 0;

        DB::transaction(function () use ($target, $normalizedTargetPos, $requestedIds, $qtyMap, &$updatedIds, &$removedIds, &$transferredCount): void {
            /** @var EloquentCollection<int, Inventory> $sources */
            $sources = Inventory::where('entity_id', $this->entity->id)
                ->whereIn('id', $requestedIds)
                ->get();

            $targetExisting = Inventory::where('entity_id', $target->id)->get();
            $nextTargetOrder = (int) $targetExisting
                ->filter(fn (Inventory $inv) => $this->normalizePosition($inv->position) === $normalizedTargetPos)
                ->max('sort_order');

            foreach ($sources as $source) {
                $sourceAmount = max(1, (int) ($source->amount ?? 1));
                $moveQty = min($sourceAmount, $qtyMap[$source->id] ?? $sourceAmount);
                $transferredCount++;

                $matchingTarget = $this->findMatchingTargetStack($targetExisting, $source, $normalizedTargetPos);

                if ($moveQty >= $sourceAmount) {
                    if ($matchingTarget) {
                        $matchingTarget->amount = (int) ($matchingTarget->amount ?? 0) + $sourceAmount;
                        $matchingTarget->saveQuietly();
                        $source->delete();
                    } else {
                        $nextTargetOrder++;
                        $source->entity_id = $target->id;
                        $source->position = $normalizedTargetPos;
                        $source->is_equipped = false;
                        $source->sort_order = $nextTargetOrder;
                        $source->saveQuietly();
                        $targetExisting->push($source);
                    }
                    $removedIds[] = $source->id;
                } else {
                    $source->amount = $sourceAmount - $moveQty;
                    $source->saveQuietly();
                    $updatedIds[] = $source->id;

                    if ($matchingTarget) {
                        $matchingTarget->amount = (int) ($matchingTarget->amount ?? 0) + $moveQty;
                        $matchingTarget->saveQuietly();
                    } else {
                        $nextTargetOrder++;
                        $clone = $source->replicate(['entity_id']);
                        $clone->entity_id = $target->id;
                        $clone->amount = $moveQty;
                        $clone->position = $normalizedTargetPos;
                        $clone->is_equipped = false;
                        $clone->sort_order = $nextTargetOrder;
                        $clone->saveQuietly();
                        $targetExisting->push($clone);
                    }
                }
            }

            $this->entity->touchQuietly();
            $target->touchQuietly();
        });

        $updated = $updatedIds === []
            ? []
            : Inventory::where('entity_id', $this->entity->id)
                ->whereIn('id', $updatedIds)
                ->with($this->eagerRelations())
                ->get()
                ->map(fn (Inventory $inv) => $this->serializeItem($inv))
                ->values()
                ->all();

        return [
            'transferred_count' => $transferredCount,
            'target' => [
                'id' => $target->id,
                'name' => $target->name,
                'url' => route('entities.inventory', [$this->campaign, $target]),
            ],
            'updated' => $updated,
            'removed_ids' => $removedIds,
        ];
    }

    public function promoteToItem(Inventory $inventory): Inventory
    {
        $itemType = EntityType::findOrFail(EntityTypeCode::Item->id());

        return DB::transaction(function () use ($inventory, $itemType): Inventory {
            $data = [
                'name' => $inventory->itemName(),
                'price' => $inventory->price,
                'weight' => $inventory->weight,
                'image_uuid' => $inventory->image_uuid,
                'is_private' => ! $inventory->isVisibleAll(),
            ];

            /** @var Item $item */
            $item = $this->entityCreationService
                ->campaign($this->campaign)
                ->user($this->user)
                ->entityType($itemType)
                ->create($data);

            $hasDescription = filled($inventory->description);
            if ($hasDescription && $item->entity) {
                $item->entity->entry = '<p>' . nl2br(e($inventory->description)) . '</p>';
                $item->entity->save();
            }

            $inventory->item_id = $item->id;
            $inventory->name = null;
            $inventory->price = null;
            $inventory->weight = null;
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
            if ($replace) {
                Inventory::where('entity_id', $this->entity->id)->delete();
            }

            $sourceItems = $source->inventories()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $nextOrder = (int) Inventory::where('entity_id', $this->entity->id)->max('sort_order');
            $created = new Collection;

            foreach ($sourceItems as $old) {
                if ($old->item_id && (! $old->item || ! $old->item->entity)) {
                    continue;
                }
                $nextOrder++;
                $copy = $old->replicate(['entity_id']);
                $copy->entity_id = $this->entity->id;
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

    protected function findMatchingTargetStack(Collection $targetExisting, Inventory $source, ?string $targetPosition): ?Inventory
    {
        $sourceVis = $source->visibility_id instanceof Visibility
            ? $source->visibility_id->value
            : (int) ($source->visibility_id ?? Visibility::All->value);

        return $targetExisting->first(function (Inventory $candidate) use ($source, $targetPosition, $sourceVis): bool {
            $candPos = $this->normalizePosition($candidate->position);
            $candVis = $candidate->visibility_id instanceof Visibility
                ? $candidate->visibility_id->value
                : (int) ($candidate->visibility_id ?? Visibility::All->value);

            if ($candPos !== $targetPosition || $candVis !== $sourceVis || $candidate->is_equipped) {
                return false;
            }

            if ($source->item_id !== null) {
                return (int) $candidate->item_id === (int) $source->item_id
                    && (string) ($candidate->name ?? '') === (string) ($source->name ?? '')
                    && (string) ($candidate->price ?? '') === (string) ($source->price ?? '')
                    && (string) ($candidate->weight ?? '') === (string) ($source->weight ?? '')
                    && (string) ($candidate->charges ?? '') === (string) ($source->charges ?? '');
            }

            return $candidate->item_id === null
                && (string) ($candidate->name ?? '') === (string) ($source->name ?? '')
                && (string) ($candidate->description ?? '') === (string) ($source->description ?? '')
                && (string) ($candidate->price ?? '') === (string) ($source->price ?? '')
                && (string) ($candidate->weight ?? '') === (string) ($source->weight ?? '')
                && (string) ($candidate->charges ?? '') === (string) ($source->charges ?? '');
        });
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
        $trimmed = mb_trim($position);

        return $trimmed === '' ? null : $trimmed;
    }
}
