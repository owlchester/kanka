<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;
use App\Models\Entity;

class EventFilter extends DatagridFilter
{
    public const array COMMON = ['locations', 'tags', 'participants', 'date'];

    /**
     * Filters available for events
     */
    public function build()
    {
        $this
            ->add('name')
            ->add('type')
            ->parent(EntityTypeCode::Event->id())
            ->add('date')
            ->locations()
            ->add([
                'field' => 'participants',
                'label' => __('events.participants.title'),
                'type' => 'selectMultiple',
                'route' => route('search.entities-with-relations', $this->campaign),
                'placeholder' => __('crud.placeholders.search'),
                'model' => Entity::class,
                'multiple' => true,
            ])
            ->standardFilters();
    }
}
