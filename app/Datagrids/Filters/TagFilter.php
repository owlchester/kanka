<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;

class TagFilter extends DatagridFilter
{
    /**
     * Filters available for tags
     */
    public function build()
    {
        $this
            ->add('name')
            ->add('type')
            ->parent(EntityTypeCode::Tag->id())
            ->add('is_auto_applied')
            ->isPrivate()
            ->template()
            ->archived()
            ->hasImage()
            ->hasEntry()
            ->hasPosts()
            ->hasEntityFiles()
            ->hasAttributes()
            ->attributes()
            ->connections();
    }
}
