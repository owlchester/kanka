<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;

class LocationFilter extends DatagridFilter
{
    public const array COMMON = ['parent_id', 'tags', 'type', 'status_id'];

    /**
     * Filters available for locations
     */
    public function build()
    {
        $this
            ->add('name')
            ->add('title')
            ->add('type')
            ->add('status_id')
            ->parent(EntityTypeCode::Location->id())
            ->standardFilters();
    }
}
