<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;

class RaceFilter extends DatagridFilter
{
    public const array COMMON = ['locations', 'tags', 'type', 'status_id'];

    /**
     * Filters available for races
     */
    public function build()
    {
        $this
            ->add('name')
            ->add('type')
            ->parent(EntityTypeCode::Race->id())
            ->locations()
            ->add('status_id')
            ->standardFilters();
    }
}
