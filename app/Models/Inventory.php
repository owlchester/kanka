<?php

namespace App\Models;

use App\Enums\Visibility;
use App\Models\Concerns\Blameable;
use App\Models\Concerns\HasVisibility;
use App\Models\Concerns\Sanitizable;
use App\Observers\InventoryObserver;
use App\Services\Images\Avatar;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Class Inventory
 *
 * @property int $entity_id
 * @property ?int $item_id
 * @property ?string $name
 * @property ?int $amount
 * @property ?string $position
 * @property ?string $description
 * @property ?string $image_uuid
 * @property bool $is_equipped
 * @property bool $copy_item_entry
 * @property int $sort_order
 * @property ?string $price
 * @property ?string $weight
 * @property ?string $charges
 * @property ?Item $item
 * @property ?Entity $entity
 * @property ?Image $image
 */
#[ObservedBy(InventoryObserver::class)]
class Inventory extends Model
{
    use Blameable;
    use HasVisibility;
    use Sanitizable;

    /**
     * Fillable fields
     */
    public $fillable = [
        'entity_id',
        'item_id',
        'name',
        'amount',
        'position',
        'description',
        'visibility_id',
        'created_by',
        'is_equipped',
        'copy_item_entry',
        'image_uuid',
        'sort_order',
        'price',
        'weight',
        'charges',
    ];

    public $casts = [
        'visibility_id' => Visibility::class,
        'is_equipped' => 'boolean',
        'copy_item_entry' => 'boolean',
        'sort_order' => 'integer',
        'amount' => 'integer',
    ];

    protected $attributes = [
        'is_equipped' => false,
        'copy_item_entry' => false,
        'sort_order' => 0,
        'amount' => 1,
    ];

    protected array $sanitizable = [
        'name',
        'position',
        'description',
        'price',
        'weight',
        'charges',
    ];

    /**
     * @return BelongsTo<Entity, $this>
     */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * @return HasOne<Image, $this>
     */
    public function image(): HasOne
    {
        return $this->hasOne(Image::class, 'id', 'image_uuid');
    }

    /**
     * List of recently used positions for the form suggestions
     */
    public function scopePositionList(Builder $builder, Campaign $campaign): Builder
    {
        return $builder->groupBy('position')
            ->whereNotNull('position')
            ->where('position', '!=', '')
            ->leftJoin('entities as e', 'e.id', 'inventories.entity_id')
            ->where('e.campaign_id', $campaign->id)
            ->orderBy('position', 'asc')
            ->limit(50);
    }

    /**
     * Get the item name, either custom or attached object
     */
    public function itemName(): string
    {
        if (empty($this->name) && ! empty($this->item)) {
            return (string) $this->item->name;
        }

        return (string) $this->name;
    }

    /**
     * Copy an entity inventory to another target
     */
    public function copyTo(Entity $target, bool $sameCampaign): bool
    {
        $without = $sameCampaign ? ['entity_id'] : ['entity_id', 'item_id', 'image_uuid'];
        $new = $this->replicate($without);
        $new->entity_id = $target->id;
        if ($sameCampaign) {
            return $new->save();
        }
        if (empty($new->name)) {
            return false;
        }

        return $new->save();
    }

    public function isEquipped(): bool
    {
        return $this->is_equipped;
    }

    public function effectivePrice(): ?string
    {
        if (filled($this->price)) {
            return (string) $this->price;
        }

        return filled($this->item?->price) ? (string) $this->item->price : null;
    }

    public function effectiveWeight(): ?string
    {
        if (filled($this->weight)) {
            return (string) $this->weight;
        }

        return filled($this->item?->weight) ? (string) $this->item->weight : null;
    }

    public function effectiveSize(): ?string
    {
        return filled($this->item?->size) ? (string) $this->item->size : null;
    }

    public function effectiveImageUrl(int $size = 192): ?string
    {
        if ($this->item?->entity?->hasImage()) {
            return Avatar::for($this->item->entity)->size($size)->thumbnail();
        }

        if ($this->image) {
            return $this->image->getUrl($size);
        }

        return null;
    }
}
