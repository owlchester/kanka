<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;
use App\Models\Entity;

class ItemFilter extends DatagridFilter
{
    public const array COMMON = ['type', 'tags', 'locations', 'creators'];

    /**
     * Filters available for items
     */
    public function build()
    {
        $this
            ->add('name')
            ->add('type')
            ->parent(EntityTypeCode::Item->id())
            ->add('price')
            ->add('size')
            ->add('weight')
            ->locations()
            ->add([
                'field' => 'creators',
                'label' => __('items.fields.creators'),
                'type' => 'selectMultiple',
                'route' => route('search.entities-with-relations', $this->campaign),
                'model' => Entity::class,
                'multiple' => true,
                'placeholder' => __('crud.placeholders.search'),
            ])
            ->standardFilters();
    }
}
