<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;

class ApiController extends Controller
{
    protected function ensureBelongsTo(int|string|null $foreignKey, int|string $parentId): void
    {
        abort_unless($foreignKey !== null && (int) $foreignKey === (int) $parentId, 404);
    }
}
