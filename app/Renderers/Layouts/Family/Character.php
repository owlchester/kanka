<?php

namespace App\Renderers\Layouts\Family;

use App\Enums\EntityTypeCode;
use App\Facades\Module;
use App\Renderers\Layouts\Columns\Standard;
use App\Renderers\Layouts\Layout;

class Character extends Layout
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
            'character_id' => [
                'key' => 'name',
                'label' => Module::for(EntityTypeCode::Character)->singular(),
                'render' => Standard::CHARACTER,
            ],
            'type' => [
                'key' => 'type',
                'label' => __('crud.fields.type'),
                'render' => function (\App\Models\Character $model) {
                    return $model->entity->type;
                },
            ],
            'locations' => [
                'key' => 'locations',
                'label' => Module::for(EntityTypeCode::Location)->plural(),
                'render' => Standard::ENTITY_LOCATIONS,
            ],
            'families' => [
                'key' => 'families',
                'label' => Module::for(EntityTypeCode::Family)->plural(),
                'render' => Standard::ENTITYLIST,
                'with' => ['characterFamilies', 'family'],
                'visible' => function () {
                    return ! request()->has('family_id');
                },
            ],
            'tags' => [
                'render' => Standard::TAGS,
            ],
        ];

        return $columns;
    }
}
