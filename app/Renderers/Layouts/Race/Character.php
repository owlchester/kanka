<?php

namespace App\Renderers\Layouts\Race;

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
        return [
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
            'races' => [
                'key' => 'races',
                'label' => Module::for(EntityTypeCode::Race)->plural(),
                'class' => self::ONLY_DESKTOP,
                'render' => Standard::ENTITYLIST,
                'with' => ['characterRaces', 'race'],
                'visible' => function () {
                    return ! request()->has('race_id');
                },
            ],
            'tags' => [
                'render' => Standard::TAGS,
            ],
        ];
    }
}
