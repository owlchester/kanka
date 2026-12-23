<?php

namespace App\Renderers\Layouts\Quest;

use App\Enums\EntityTypeCode;
use App\Facades\Module;
use App\Renderers\Layouts\Columns\Standard;
use App\Renderers\Layouts\Layout;

class Quest extends Layout
{
    /**
     * Available columns
     *
     * @return array[]
     */
    public function columns(): array
    {
        $columns = [
            'image' => [
                'render' => Standard::IMAGE,
            ],
            'name' => [
                'key' => 'name',
                'label' => Module::for(EntityTypeCode::Quest)->singular(),
                'render' => Standard::ENTITYLINK,
            ],
            'type' => [
                'key' => 'type',
                'label' => __('crud.fields.type'),
                'render' => function (\App\Models\Quest $model) {
                    return $model->entity->type;
                },
            ],
            'date' => [
                'key' => 'date',
                'label' => __('quests.fields.date'),
                'render' => Standard::DATE,
            ],
            'completed' => [
                'key' => 'status',
                'label' => __('quests.fields.status'),
                'render' => function (\App\Models\Quest $model) {
                    if ($model->entity->status) {
                        return '<i class="' . $model->entity->status->icon() . '" data-title="' . $model->entity->status->setRelation('entityType', $model->entity->entityType)->name() . '" aria-hidden="true"></i>';
                    }

                    return '';
                },
            ],
            'location' => [
                'key' => 'locations',
                'label' => Module::for(EntityTypeCode::Location)->plural(),
                'render' => Standard::ENTITY_LOCATIONS,
                'disableSort' => true,
            ],
            'tags' => [
                'render' => Standard::TAGS,
            ],
        ];

        return $columns;
    }
}
