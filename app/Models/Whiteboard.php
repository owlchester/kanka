<?php

namespace App\Models;

use App\Enums\EntityTypeCode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property string $name
 * @property int|bool $is_private
 * @property array $data
 * @property WhiteboardShape[]|Collection $shapes
 */
class Whiteboard extends MiscModel
{
    use HasFactory;

    public $fillable = [
        'campaign_id',
        'data',
        'is_private',
    ];

    public $casts = [
        'data' => 'array',
    ];

    protected array $sortable = [
        'name',
    ];

    /**
     * Get the entity_type id from the entity_types table
     */
    public function entityTypeId(): int
    {
        return (int) EntityTypeCode::Whiteboard->id();
    }

    public function shapes(): HasMany
    {
        return $this->hasMany(WhiteboardShape::class);
    }
}
