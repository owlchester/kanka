<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;
use App\Models\Entity;

class JournalFilter extends DatagridFilter
{
    public const array COMMON = ['author_id', 'tags', 'locations', 'date_start'];

    /**
     * Filters available for journals
     */
    public function build()
    {
        $this
            ->add('name')
            ->add('type')
            ->parent(EntityTypeCode::Journal->id())
            ->dateRange()
            ->add([
                'field' => 'author_id',
                'label' => __('journals.fields.author'),
                'type' => 'select2',
                'route' => route('search.entities-with-relations', $this->campaign),
                'placeholder' => __('journals.placeholders.author'),
                'model' => Entity::class,
            ])
            ->locations()
            ->standardFilters();
    }
}
