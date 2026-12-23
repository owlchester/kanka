<?php

namespace App\Datagrids\Filters;

class DiceRollFilter extends DatagridFilter
{
    public const array COMMON = ['name', 'tags', 'character_id'];

    /**
     * Filters available for dice rolls
     */
    public function build()
    {
        $this
            ->add('name')
            ->character()
            ->isPrivate()
            ->archived()
            ->tags();
    }
}
