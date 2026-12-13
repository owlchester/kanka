<?php

namespace App\Models;

use App\Models\Concerns\Copiable;
use App\Models\Concerns\HasCampaign;
use App\Models\Concerns\HasEntity;
use App\Models\Concerns\HasFilters;
use App\Models\Concerns\LastSync;
use App\Models\Concerns\Paginatable;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\SortableTrait;
use App\Models\Concerns\TouchSilently;
use App\Models\Scopes\ActiveEntityScope;
use App\Models\Scopes\SubEntityScopes;
use App\Traits\ExportableTrait;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Class MiscModel
 *
 * @property int $id
 * @property int $campaign_id
 * @property string $name
 * @property ?Entity $entity
 * @property string $image
 * @property string $tooltip
 * @property string $header_image
 * @property bool|int $is_private
 * @property string[] $nullableForeignKeys
 *
 * @method static self|Builder sort(array $filters, array $defaultOrder = [])
 */
abstract class MiscModel extends Model
{
    use Copiable;
    use ExportableTrait;
    use HasCampaign;
    use HasEntity;
    use HasFilters;
    use LastSync;
    use Paginatable;
    use Searchable;
    use SortableTrait;
    use SubEntityScopes;
    use TouchSilently;

    public $timestamps = false;

    protected $appends = ['name'];

    protected $touches = ['entity'];

    /**
     * Explicit fields for filtering.
     * Ex. ['sex']
     */
    protected array $explicitFilters = [];

    /**
     * Fields that can be set to null (foreign keys)
     *
     * @var string[]
     */
    public array $nullableForeignKeys = [];

    /**
     * Default ordering
     */
    protected string $defaultOrderField = 'name';

    protected string $defaultOrderDirection = 'asc';

    protected static function booted(): void
    {
        static::addGlobalScope(new ActiveEntityScope);

        static::creating(function (self $model): void {
            // Non-admin forms don't expose the privacy field. Treat a null
            // value as the public default rather than persisting null.
            if ($model->is_private === null) {
                $model->is_private = false;
            }
        });
    }

    /**
     * Every misc model has an attached entity
     *
     * @return MorphOne<Entity, $this>
     */
    public function entity(): MorphOne
    {
        return $this->morphOne(Entity::class, 'child', 'child_type', 'entity_id')->chaperone('child');
    }

    /**
     * Update the parent entity timestamp without triggering its observer cascade.
     */
    public function touchOwners(): void
    {
        if ($this->relationLoaded('entity')) {
            $this->entity?->touchQuietly();

            return;
        }

        $this->entity()->withoutGlobalScopes()->update([
            'updated_at' => $this->freshTimestampString(),
        ]);
    }

    /**
     * Determine if model inheriting miscModel has an actual entity
     */
    public function hasEntity(): bool
    {
        return method_exists($this, 'entityTypeID');
    }

    public function getNameAttribute(mixed $value): mixed
    {
        if ($this->exists) {
            return $this->entity?->name;
        }

        return $value;
    }

    /**
     * Available datagrid actions
     * Todo: move this out of the model
     *
     * @throws Exception
     */
    public function datagridActions(Campaign $campaign): array
    {
        $actions = [];

        // Relations & Inventory
        if (! isset($this->hasRelations)) {
            $actions[] = [
                'route' => route('entities.relations.index', [$campaign, $this->entity]),
                'icon' => 'fa-regular fa-circle-nodes',
                'label' => 'entries/tabs.relations',
            ];

            if ($campaign->enabled('inventories')) {
                $actions[] = [
                    'route' => route('entities.inventory', [$campaign, $this->entity]),
                    'icon' => 'fa-regular fa-gem',
                    'label' => 'crud.tabs.inventory',
                ];
            }
        }

        if (auth()->check() && auth()->user()->can('update', $this->entity)) {
            if (! empty($actions)) {
                $actions[] = null;
            }
            $actions[] = [
                'route' => route('entities.edit', [$campaign, $this->entity]),
                'icon' => 'edit',
                'label' => 'crud.edit',
            ];
        }

        return $actions;
    }

    /**
     * To be overwritten by the model instance
     */
    public function showProfileInfo(): bool
    {
        return ! empty($this->entity->type) || $this->entity->aliases->isNotEmpty();
    }

    /**
     * Row classes for entities
     */
    public function rowClasses(): string
    {
        $classes = [];
        if ($this->is_private) {
            $classes[] = 'entity-private';
        }

        $statusClass = $this->entity->statusClass();
        if ($statusClass !== '') {
            $classes[] = $statusClass;
        }

        return implode(' ', $classes);
    }

    /**
     * Boilerplate
     */
    public function entityTypeId(): int
    {
        return 0;
    }

    public function isPrivate(): bool
    {
        return (bool) $this->is_private;
    }
}
