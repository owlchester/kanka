<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;

class TagFilter extends DatagridFilter
{
    public const array COMMON = ['name', 'type', 'parent_id', 'is_auto_applied'];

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
