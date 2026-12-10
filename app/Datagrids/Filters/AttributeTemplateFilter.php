<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;

class AttributeTemplateFilter extends DatagridFilter
{
    /**
     * Filters available for attribute templates
     */
    public function build()
    {
        $this
            ->add('name')
            ->parent(EntityTypeCode::AttributeTemplate->id())
            ->add('is_enabled')
            ->isPrivate()
            ->template()
            ->archived()
            ->hasAttributes()
            ->tags()
            ->attributes()
            ->connections();
    }
}
