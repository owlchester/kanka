<?php

namespace App\Facades;

use App\Renderers\DatagridRenderer;
use Illuminate\Support\Facades\Facade;

/**
 * Class Datagrid
 *
 * @see DatagridRenderer
 *
 * @mixin DatagridRenderer
 */
class Datagrid extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return DatagridRenderer::class;
    }
}
