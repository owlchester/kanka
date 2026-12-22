<?php

namespace App\Datagrids\Filters;

class CharacterFilter extends DatagridFilter
{
    public const array COMMON = ['locations', 'tags', 'organisations', 'has_image'];

    /**
     * Filters available for characters
     */
    public function build()
    {
        $this
            ->add('name')
            ->add('title')
            ->families()
            ->locations()
            ->races()
            ->organisations()
            ->add('type')
            ->add('age')
            ->add('sex')
            ->add('pronouns')
            ->add('status_id')
            ->standardFilters();
    }
}
