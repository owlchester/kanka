<?php

namespace App\Renderers\Layouts\Entity;

use App\Renderers\Layouts\Columns\Standard;
use App\Renderers\Layouts\Layout;

class Relation extends Layout
{
    /**
     * Available columns
     *
     * @return array[]
     */
    public function columns(): array
    {
        $columns = [
            'relation' => [
                'key' => 'relation',
                'label' => __('entities/relations.fields.role'),
                'render' => function ($relation) {
                    $icon = '';
                    if ($relation->isPinned()) {
                        $icon =
                            '<i class="fa-regular fa-star" data-title="' .
                            __('crud.fields.is_star') .
                            '" data-toggle="tooltip"></i> ';
                    }

                    $text = e($relation->relation);
                    if (
                        auth()->check() &&
                        auth()->user()->can('update', $relation)
                    ) {
                        $url = route(
                            $relation->url('edit'),
                            $relation->routeParams([
                                'campaign' => $relation->campaign_id,
                            ]),
                        );
                        $text =
                            '<a href="' .
                            $url .
                            '" class="text-link" data-toggle="dialog" data-url="' .
                            $url .
                            '">' .
                            $text .
                            '</a>';
                    }

                    if ($relation->hasKinship()) {
                        $text .= view('entities.pages.relations.kinship', compact('relation'))->render();
                    }

                    return $icon . $text;
                },
            ],
            'target' => [
                'key' => 'target.name',
                'label' => __('fields.entry.label'),
                'render' => Standard::ENTITYLINK,
                'with' => 'target',
            ],
            'locations' => [
                'label' => __('entities.locations'),
                'render' => Standard::ENTITY_LOCATIONS,
                'with' => 'target',
            ],
            'attitude' => [
                'key' => 'attitude',
                'label' => __('entities/relations.fields.attitude'),
                'class' => 'hidden-xs hidden-sm',
                'render' => function ($relation) {
                    /** @var \App\Models\Relation $relation */
                    $icon = '';
                    if (empty($relation->colour)) {
                        return $relation->attitude;
                    }
                    $html = '<div class="flex items-center gap-1">';
                    $icon =
                        '<div class="inline-block p-1 rounded-2xl w-4 h-4" style="background-color: ' .
                        $relation->colour .
                        '; "></div>';

                    return $html .
                        $icon .
                        '<div class="grow">' .
                        $relation->attitude .
                        '</div></div>';
                },
            ],
            'visibility' => [
                'label' => '',
                'render' => Standard::VISIBILITY,
            ],
        ];

        return $columns;
    }

    /**
     * Available actions on each row
     */
    public function actions(): array
    {
        return [self::ACTION_EDIT_DIALOG, self::ACTION_DELETE];
    }
}
