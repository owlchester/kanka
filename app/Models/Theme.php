<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Theme
 *
 * @property string $name
 */
class Theme extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
    ];

    /**
     * @return HasMany<Campaign, $this>
     */
    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class, 'theme_id');
    }

    public function __toString(): string
    {
        return __('profiles.theme.themes.' . $this->name);
    }
}
