<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;

class FamilyFilter extends DatagridFilter
{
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
