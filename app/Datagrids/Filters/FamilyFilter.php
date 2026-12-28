<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;

class FamilyFilter extends DatagridFilter
{
    public const array COMMON = ['locations', 'tags', 'member_id', 'status_id'];

    /**
     * Filters available for families
     */
    public function build()
    {
        $this
            ->add('name')
            ->add('type')
            ->parent(EntityTypeCode::Family->id())
            ->locations()
            ->character('member_id')
            ->add('status_id')
            ->standardFilters();
    }
}
