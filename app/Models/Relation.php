<?php

namespace App\Models;

use App\Enums\Kinship;
use App\Enums\KinshipSubtype;
use App\Enums\Visibility;
use App\Models\Concerns\Blameable;
use App\Models\Concerns\HasCampaign;
use App\Models\Concerns\HasFilters;
use App\Models\Concerns\HasVisibility;
use App\Models\Concerns\Orderable;
use App\Models\Concerns\Paginatable;
use App\Models\Concerns\Sanitizable;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\Sortable;
use App\Models\Concerns\SortableTrait;
use App\Models\Scopes\Pinnable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class Relation
 *
 * @property int $id
 * @property string $relation
 * @property ?Kinship $kinship
 * @property ?KinshipSubtype $kinship_subtype
 * @property int $attitude
 * @property ?int $mirror_id
 * @property int $owner_id
 * @property int $target_id
 * @property bool $is_pinned
 * @property string $colour
 * @property string $marketplace_uuid
 * @property Relation|null $mirror
 * @property ?Entity $target
 * @property Entity $owner
 * @property int $created_at
 * @property int $updated_at
 */
class Relation extends Model
{
    use Blameable;
    use HasCampaign;
    use HasFactory;
    use HasFilters;
    use HasVisibility;
    use Orderable;
    use Paginatable;
    use Pinnable;
    use Sanitizable;
    use Searchable;
    use Sortable;
    use SortableTrait;

    protected $fillable = [
        'campaign_id',
        'owner_id',
        'target_id',
        'relation',
        'kinship',
        'kinship_subtype',
        'visibility_id',
        'mirror_id',
        'attitude',
        'is_pinned',
        'colour',
    ];

    protected array $sortable = [
        'owner',
        'owner.name',
        'relation',
        'target.name',
        'attitude',
        'is_pinned',
        'mirror_id',
        'visibility_id',
    ];

    protected array $defaultSort = [
        ['relation' => 'asc'],
        ['attitude' => 'asc'],
    ];

    /**
     * Fields that can be sorted on
     */
    public array $sortableColumns = [
        'owner.name',
        'target.name',
        'relation',
        'attitude',
        'is_pinned',
        'mirror_id',
        'visibility_id',
    ];

    public string $defaultOrderField = 'relation';

    public $casts = [
        'kinship' => Kinship::class,
        'kinship_subtype' => KinshipSubtype::class,
        'visibility_id' => Visibility::class,
        'is_pinned' => 'boolean',
    ];

    protected array $sanitizable = [
        'relation',
    ];

    public function scopeOrdered(Builder $query, string $order = 'asc'): Builder
    {
        return $query
            ->orderBy('relation', $order)
            ->orderBy('attitude', 'asc');
    }

    /**
     * @return BelongsTo<Entity, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'owner_id', 'id');
    }

    /**
     * @return BelongsTo<Entity, $this>
     */
    public function target(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'target_id', 'id');
    }

    /**
     * @return BelongsTo<Relation, $this>
     */
    public function mirror(): BelongsTo
    {
        return $this->belongsTo(Relation::class, 'mirror_id', 'id');
    }

    /**
     * Check if a relation has a structured kinship type
     */
    public function hasKinship(): bool
    {
        return $this->kinship !== null;
    }

    /**
     * Scope to relations with a structured kinship type
     */
    public function scopeKinship(Builder $query, ?Kinship $kinship = null): Builder
    {
        if ($kinship === null) {
            return $query->whereNotNull('kinship');
        }

        return $query->where('kinship', $kinship->value);
    }

    /**
     * Check if a relation is mirrored
     */
    public function isMirrored(): bool
    {
        return ! empty($this->mirror_id);
    }

    /**
     * Create a mirror of the relation
     */
    public function createMirror(?string $targetRelation = null): self
    {
        $target = $targetRelation ?? request()->get('target_relation');

        if (! empty($target)) {
            $mirrorRelation = $target;
        } elseif ($this->kinship !== null && ! $this->kinship->isSymmetric()) {
            $mirrorRelation = $this->kinship->inverse()->defaultLabel();
        } else {
            $mirrorRelation = $this->relation;
        }

        $mirror = Relation::create([
            'owner_id' => $this->target_id,
            'target_id' => $this->owner_id,
            'campaign_id' => $this->campaign_id,
            'relation' => $mirrorRelation,
            'kinship' => $this->kinship?->inverse(),
            'kinship_subtype' => $this->kinship !== null ? $this->kinship_subtype : null,
            'attitude' => $this->attitude,
            'colour' => $this->colour,
            'visibility_id' => $this->visibility_id,
            'is_pinned' => $this->isPinned(),
            'mirror_id' => $this->id,
        ]);

        // Update this relation to keep track of everything
        $this->update(['mirror_id' => $mirror->id]);

        return $mirror;
    }

    /**
     * Performance with for datagrids
     */
    public function scopePreparedWith(Builder $query): Builder
    {
        return $query
            ->with([
                'owner',
                'owner.entityType',
                'target',
                'target.entityType',
            ])
            ->has('owner')
            ->has('target');
    }

    /**
     * Performance with for datagrids
     */
    public function scopePreparedSelect(Builder $query): Builder
    {
        $defaults = ['id', 'target_id', 'owner_id', 'relation', 'kinship', 'kinship_subtype', 'mirror_id', 'is_pinned', 'attitude', 'visibility_id', 'colour'];
        $tableName = $this->getTable();
        $prefixedFields = [];
        foreach ($defaults as $field) {
            $prefixedFields[] = $tableName . '.' . $field;
        }

        return $query->select($prefixedFields);
    }

    /**
     * When setting the colour, remove the '#' from the db
     *
     * @param  string  $colour
     */
    public function setColourAttribute($colour)
    {
        $this->attributes['colour'] = mb_ltrim($colour ?? '', '#');
    }

    /**
     * When getting the colour, remove the '#' from the db
     */
    public function getColourAttribute(): string
    {
        if (empty($this->attributes['colour'])) {
            return '';
        }

        return '#' . $this->attributes['colour'];
    }

    /** Fake entity type ID */
    public function entityTypeID(): int
    {
        return 0;
    }

    /**
     * Functions for the datagrid2
     */
    public function deleteName(): string
    {
        return (string) $this->relation;
    }

    public function url(string $where): string
    {
        return 'entities.relations.' . $where;
    }

    public function routeParams(array $options = []): array
    {
        return $options + ['entity' => $this->owner_id, 'relation' => $this->id, 'mode' => 'table'];
    }

    public function actionDeleteConfirmOptions(): array
    {
        return ['mirrored' => $this->isMirrored()];
    }

    /**
     * Relations don't use the default filterable columns available to entities
     */
    protected function defaultFilterableColumns(): array
    {
        return [];
    }

    /**
     * Define the fields unique to this model that can be used on filters
     *
     * @return string[]
     */
    public function filterableColumns(): array
    {
        return [
            'name',
            'attitude',
            'relation',
            'kinship',
            'kinship_subtype',
            'owner_id',
            'target_id',
            'is_pinned',
            'is_mirrored',
        ];
    }

    public function hasSearchableFields(): bool
    {
        return false;
    }

    public function exportFields(): array
    {
        return [
            'id',
            'owner_id',
            'target_id',
            'relation',
            'kinship',
            'kinship_subtype',
            'visibility_id',
            'mirror_id',
            'attitude',
            'is_pinned',
            'colour',
            'marketplace_uuid',
        ];
    }

    /**
     * On the datagrid tables, add data-* attributes to help people style with css
     */
    public function rowAttributes(): array
    {
        $attributes = [];
        $attributes['attitude'] = $this->attitude;
        $attributes['visibility'] = $this->visibility_id;

        return $attributes;
    }
}
