<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;
use App\Models\Entity;

class QuestFilter extends DatagridFilter
{
    public const array COMMON = ['status_id', 'tags', 'locations', 'instigator_id'];

    /**
     * Filters available for quests
     */
    public function build()
    {
        $this
            ->add('name')
            ->add('type')
            ->dateRange()
            ->add('status_id')
            ->add([
                'field' => 'instigator_id',
                'label' => __('quests.fields.instigator'),
                'type' => 'select2',
                'route' => route('search.entities-with-relations', $this->campaign),
                'placeholder' => __('search.placeholders.entry'),
                'model' => Entity::class,
            ])
            ->locations()
            ->parent(EntityTypeCode::Quest->id())
            ->add([
                'field' => 'quest_element_id',
                'label' => __('fields.entry.label'),
                'type' => 'select2',
                'route' => route('search.entities-with-relations', $this->campaign),
                'placeholder' => __('quests.placeholders.entity'),
                'model' => Entity::class,
            ])
            ->add('element_role')
            ->standardFilters();
    }
}
