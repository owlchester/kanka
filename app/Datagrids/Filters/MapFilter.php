<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;

class MapFilter extends DatagridFilter
{
    /**
     * Filters available for maps
     */
    public function build()
    {
        $this
            ->add('name')
            ->add('type')
            ->parent(EntityTypeCode::Map->id())
            ->location()
            ->standardFilters();
    }
}
