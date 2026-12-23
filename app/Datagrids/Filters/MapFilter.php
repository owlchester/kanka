<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;

class MapFilter extends DatagridFilter
{
    public const array COMMON = ['name', 'tags', 'location_id', 'type'];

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
