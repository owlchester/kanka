<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;

class CreatureFilter extends DatagridFilter
{
    public const array COMMON = ['locations', 'tags', 'type', 'status_id'];

    /**
     * Filters available for creatures
     */
    public function build()
    {
        $this
            ->add('name')
            ->add('type')
            ->parent(EntityTypeCode::Creature->id())
            ->locations()
            ->add('status_id')
            ->standardFilters();
    }
}
