<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;

class OrganisationFilter extends DatagridFilter
{
    public const array COMMON = ['locations', 'tags', 'member_id', 'status_id'];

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
