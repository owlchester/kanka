<?php

namespace App\Datagrids\Filters;

class CustomEntityFilter extends DatagridFilter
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
            ->add('status_id')
            ->parent($this->entityType->id)
            ->locations()
            ->standardFilters();
    }
}
