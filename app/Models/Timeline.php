<?php

namespace App\Models;

use App\Enums\EntityTypeCode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Class Timeline
 *
 * @property TimelineEra[]|Collection $eras
 * @property int|bool $revert_order
 */
class Timeline extends MiscModel
{
    use HasFactory;

    public $fillable = [
        'campaign_id',
        'calendar_id',
        'is_private',
    ];

    protected array $sortable = [
        'name',
        'type',
    ];

    /**
     * Nullable values (foreign keys)
     *
     * @var string[]
     */
    public array $nullableForeignKeys = [
        'calendar_id',
    ];

    /**
     * Foreign relations to add to export
     */
    protected array $foreignExport = [
        'eras',
        'elements',
    ];

    protected array $exportFields = [
        'base',
        'calendar_id',
    ];

    protected array $apiWith = [
        'eras',
        'eras.elements',
    ];

    /**
     * @return BelongsTo<Calendar, $this>
     */
    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class, 'calendar_id', 'id');
    }

    /**
     * @return HasMany<TimelineEra, $this>
     */
    public function eras(): HasMany
    {
        return $this->hasMany(TimelineEra::class);
    }

    /**
     * @return HasMany<TimelineElement, $this>
     */
    public function elements(): HasMany
    {
        return $this->hasMany(
            TimelineElement::class,
        );
    }

    /**
     * Get the entity_type id from the entity_types table
     */
    public function entityTypeId(): int
    {
        return (int) EntityTypeCode::Timeline->id();
    }

    /**
     * Define the fields unique to this model that can be used on filters
     *
     * @return string[]
     */
    public function filterableColumns(): array
    {
        return [
            'calendar_id',
        ];
    }
}
