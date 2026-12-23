<?php

namespace App\Services\Entity;

use App\Http\Requests\GenerateInventory;
use App\Models\Inventory;
use App\Models\Item;
use App\Services\Images\Avatar;
use App\Traits\CampaignAware;
use App\Traits\EntityAware;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    use CampaignAware;
    use EntityAware;

    public function handle(GenerateInventory $request): int
    {
        return $this->generate([
            'item_amount' => (int) $request->get('item_amount', 1),
            'tags' => $request->get('tags', []),
            'match_all' => (bool) $request->boolean('match_all'),
            'amount_min' => max(1, (int) $request->get('amount_min', 1)),
            'amount_max' => max(1, (int) $request->get('amount_max', $request->get('amount_min', 1))),
            'position' => $request->get('position'),
            'replace' => (bool) $request->boolean('replace'),
        ])->count();
    }

    /**
     * Roll random candidate items without persisting.
     *
     * @return Collection<int, array{item: Item, amount: int, position: ?string}>
     */
    public function roll(array $options): Collection
    {
        $limit = max(1, min(100, (int) ($options['item_amount'] ?? 1)));
        $tags = array_values(array_filter(array_map('intval', $options['tags'] ?? [])));
        $matchAll = (bool) ($options['match_all'] ?? false);
        $amountMin = max(1, (int) ($options['amount_min'] ?? 1));
        $amountMax = max($amountMin, (int) ($options['amount_max'] ?? $amountMin));
        $position = $this->position($options['position'] ?? null);

        $query = $this->eligibleItems()
            ->whereNotIn('id', $options['exclude_item_ids'] ?? [])
            ->with(['entity.image']);

        if ($tags !== []) {
            if ($matchAll) {
                $query->whereHas('entity', function ($entityQuery) use ($tags) {
                    $entityQuery->whereHas('entityTags', function ($tagQuery) use ($tags) {
                        $tagQuery->whereIn('tag_id', $tags);
                    }, '=', count($tags));
                });
            } else {
                $query->whereHas('entity', function ($entityQuery) use ($tags) {
                    $entityQuery->whereHas('entityTags', function ($tagQuery) use ($tags) {
                        $tagQuery->whereIn('tag_id', $tags);
                    });
                });
            }
        }

        return $query
            ->inRandomOrder()
            ->limit($limit)
            ->get()
            ->map(function (Item $item) use ($amountMin, $amountMax, $position): array {
                return [
                    'item' => $item,
                    'amount' => $amountMin === $amountMax ? $amountMin : random_int($amountMin, $amountMax),
                    'position' => $position,
                ];
            });
    }

    /**
     * Format rolled candidates for preview responses.
     */
    public function formatPreview(Collection $rolled): array
    {
        return $rolled->map(function (array $entry): array {
            /** @var Item $item */
            $item = $entry['item'];

            return [
                'item_id' => $item->id,
                'name' => $item->entity->name,
                'type' => $item->entity->type,
                'amount' => $entry['amount'],
                'position' => $entry['position'] ?? '',
                'price' => $item->price,
                'weight' => $item->weight,
                'size' => $item->size,
                'image' => $item->entity->hasImage()
                    ? Avatar::for($item->entity)->size(96)->thumbnail()
                    : null,
            ];
        })->values()->all();
    }

    /**
     * Persist the retained preview, or roll for callers that did not send one.
     *
     * @return EloquentCollection<int, Inventory>
     */
    public function generate(array $options): EloquentCollection
    {
        $replace = (bool) ($options['replace'] ?? false);
        $position = $this->position($options['position'] ?? null);

        return DB::transaction(function () use ($replace, $position, $options): EloquentCollection {
            $rolled = array_key_exists('preview_items', $options)
                ? $this->resolvePreview($options['preview_items'], $position)
                : $this->roll($options);

            if ($rolled->isEmpty()) {
                if ($replace) {
                    throw ValidationException::withMessages([
                        'preview_items' => __('entities/inventories.workspace.generate_modal.empty_replace'),
                    ]);
                }

                return new EloquentCollection;
            }

            if ($replace) {
                Inventory::where('entity_id', $this->entity->id)->delete();
            }

            $nextOrder = (int) Inventory::where('entity_id', $this->entity->id)
                ->when(
                    $position === null,
                    fn ($q) => $q->where(fn ($sub) => $sub->whereNull('position')->orWhere('position', '')),
                    fn ($q) => $q->where('position', $position)
                )
                ->max('sort_order');

            $visibility = ($this->campaign ?? $this->entity->campaign)->defaultVisibility();
            $created = new EloquentCollection;
            foreach ($rolled as $entry) {
                /** @var Item $item */
                $item = $entry['item'];
                $nextOrder++;

                $inventory = new Inventory([
                    'entity_id' => $this->entity->id,
                    'item_id' => $item->id,
                    'amount' => $entry['amount'],
                    'position' => $entry['position'],
                    'sort_order' => $nextOrder,
                    'visibility_id' => $visibility->value,
                    'created_by' => auth()->id(),
                ]);
                $inventory->saveQuietly();
                $created->push($inventory);
            }

            $this->entity->touchQuietly();

            return $created;
        });
    }

    /**
     * @return Collection<int, array{item: Item, amount: int, position: ?string}>
     */
    private function resolvePreview(array $preview, ?string $position): Collection
    {
        $items = $this->eligibleItems()
            ->whereKey(array_column($preview, 'item_id'))
            ->get()
            ->keyBy('id');

        if ($items->count() !== count($preview)) {
            throw ValidationException::withMessages([
                'preview_items' => __('entities/inventories.workspace.generate_modal.unavailable_results'),
            ]);
        }

        return collect($preview)->map(fn (array $entry): array => [
            'item' => $items[(int) $entry['item_id']],
            'amount' => (int) $entry['amount'],
            'position' => $position,
        ]);
    }

    /** @return Builder<Item> */
    private function eligibleItems(): Builder
    {
        return Item::query()
            ->where('campaign_id', $this->entity->campaign_id)
            ->whereHas('entity');
    }

    private function position(?string $position): ?string
    {
        $position = mb_trim(strip_tags($position ?? ''));

        return $position === '' ? null : $position;
    }
}
