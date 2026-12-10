<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;

class OrganisationFilter extends DatagridFilter
{
    /**
     * Filters available for organisations
     */
    public function build()
    {
        $this
            ->add('name')
            ->add('type')
            ->parent(EntityTypeCode::Organisation->id())
            ->locations()
            ->character('member_id')
            ->add('status_id')
            ->standardFilters();
    }
}
