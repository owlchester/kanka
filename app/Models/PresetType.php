<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 */
class PresetType extends Model
{
    public const int MARKER = 1;

    public const int RELATION = 2;
}
