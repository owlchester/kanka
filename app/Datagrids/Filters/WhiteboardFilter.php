<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;

class WhiteboardFilter extends DatagridFilter
{
    /**
     * Filters available for timelines
     */
    public function build()
    {
        $this
            ->add('name')
            ->add('type')
            ->parent(EntityTypeCode::Whiteboard->id())
            ->isPrivate()
            ->template()
            ->hasImage()
            ->hasEntityFiles()
            ->hasAttributes()
            ->tags()
            ->attributes()
            ->connections();
    }
}
