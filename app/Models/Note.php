<?php

namespace App\Models;

use App\Enums\EntityTypeCode;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Class Note
 */
class Note extends MiscModel
{
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'is_private',
    ];

    protected array $sortable = [
        'name',
        'type',
    ];

    /**
     * Fields that can be set to null (foreign keys)
     */
    public array $nullableForeignKeys = [
    ];

    protected array $exportFields = [
        'base',
    ];

    /**
     * Get the entity_type id from the entity_types table
     */
    public function entityTypeId(): int
    {
        return (int) EntityTypeCode::Note->id();
    }
}
