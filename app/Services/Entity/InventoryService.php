<?php

namespace App\Services\Entity;

use App\Enums\Visibility;
use App\Http\Requests\GenerateInventory;
use App\Models\Inventory;
use App\Models\Item;
use App\Services\Images\Avatar;
use App\Traits\CampaignAware;
use App\Traits\EntityAware;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
        $position = isset($options['position']) && mb_trim((string) $options['position']) !== ''
            ? mb_trim((string) $options['position'])
            : null;

        $query = Item::query()
            ->where('campaign_id', $this->entity->campaign_id)
            ->whereHas('entity')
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
     * Roll and persist generated inventory items in a single transaction.
     *
     * @return EloquentCollection<int, Inventory>
     */
    public function generate(array $options): EloquentCollection
    {
        $rolled = $this->roll($options);
        $replace = (bool) ($options['replace'] ?? false);

        return DB::transaction(function () use ($rolled, $replace, $options): EloquentCollection {
            if ($replace) {
                Inventory::where('entity_id', $this->entity->id)->delete();
            }

            $position = isset($options['position']) && mb_trim((string) $options['position']) !== ''
                ? mb_trim((string) $options['position'])
                : null;

            $nextOrder = (int) Inventory::where('entity_id', $this->entity->id)
                ->when(
                    $position === null,
                    fn ($q) => $q->where(fn ($sub) => $sub->whereNull('position')->orWhere('position', '')),
                    fn ($q) => $q->where('position', $position)
                )
                ->max('sort_order');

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
                    'visibility_id' => Visibility::All->value,
                ]);
                $inventory->saveQuietly();
                $created->push($inventory);
            }

            $this->entity->touchQuietly();

            return $created;
        });
    }
}
