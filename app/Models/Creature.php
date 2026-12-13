<?php

namespace App\Models;

use App\Enums\EntityTypeCode;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Class Creature
 */
class Creature extends MiscModel
{
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'is_private',
    ];

    protected array $sortableColumns = [
        'locations',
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
    ];

    /**
     * Foreign relations to add to export
     */
    protected array $foreignExport = [];

    protected array $exportFields = [
        'base',
    ];

    /**
     * Get the entity_type id from the entity_types table
     */
    public function entityTypeId(): int
    {
        return (int) EntityTypeCode::Creature->id();
    }

    /**
     * Define the fields unique to this model that can be used on filters
     *
     * @return string[]
     */
    public function filterableColumns(): array
    {
        return [
            'locations',
        ];
    }

    /**
     * Determine if the model has profile data to be displayed
     */
    public function showProfileInfo(): bool
    {
        if ($this->entity->locations->isNotEmpty()) {
            return true;
        }

        return parent::showProfileInfo();
    }

    /**
     * Detach children when moving this entity from one campaign to another
     */
    public function detach(): void
    {
        // Pivot tables can be deleted directly
        $this->entity->locations()->detach();
    }
}
