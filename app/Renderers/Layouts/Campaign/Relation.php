<?php

namespace App\Renderers\Layouts\Campaign;

use App\Models\Relation as RelationModel;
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
        return [
            'owner' => [
                'key' => 'owner.name',
                'label' => __('entities/relations.fields.owner'),
                'render' => Standard::ENTITYLINK,
                'with' => 'owner',
            ],
            'target' => [
                'key' => 'target.name',
                'label' => __('entities/relations.fields.target'),
                'render' => Standard::ENTITYLINK,
                'with' => 'target',
            ],
            'relation' => [
                'key' => 'relation',
                'label' => __('entities/relations.fields.role'),
                'class' => self::ONLY_DESKTOP,
                'render' => function (RelationModel $model) {
                    if (empty($model->colour)) {
                        return e($model->relation);
                    }

                    $html = '<div class="flex items-center gap-1">';
                    $colour = '<div class="flex-0 w-5 h-5 inline-block rounded-2xl items-center justify-center" style="background-color: ' . e($model->colour) . '; "></div>';

                    return $html . $colour . '<div class="grow">' . e($model->relation) . '</div></div>';
                },
            ],
            'mirror_id' => [
                'key' => 'mirror_id',
                'label' => '<i class="fa-regular fa-link" title="' . __('entities/relations.hints.mirrored.title') . '" aria-hidden="true"></i><span class="sr-only">' . __('entities/relations.hints.mirrored.title') . '</span>',
                'class' => self::ONLY_DESKTOP,
                'render' => function (RelationModel $model) {
                    return $model->isMirrored()
                        ? '<i class="fa-regular fa-link" aria-hidden="true" data-toggle="tooltip" data-title="' . __('entities/relations.hints.mirrored.title') . '"></i>'
                        : '';
                },
            ],
            'is_pinned' => [
                'key' => 'is_pinned',
                'label' => '<i class="fa-regular fa-thumbtack" title="' . __('entities/relations.fields.is_star') . '" aria-hidden="true"></i><span class="sr-only">' . __('entities/relations.fields.is_star') . '</span>',
                'class' => self::ONLY_DESKTOP,
                'render' => function (RelationModel $model) {
                    return $model->isPinned()
                        ? '<i class="fa-regular fa-thumbtack" aria-hidden="true"></i><span class="sr-only">' . __('entities/relations.fields.is_star') . '</span>'
                        : '';
                },
            ],
            'attitude' => [
                'key' => 'attitude',
                'label' => __('entities/relations.fields.attitude'),
                'class' => self::ONLY_DESKTOP,
            ],
            'visibility_id' => [
                'key' => 'visibility_id',
                'label' => '<i class="fa-regular fa-eye" title="' . __('crud.fields.visibility') . '" aria-hidden="true"></i><span class="sr-only">' . __('crud.fields.visibility') . '</span>',
                'class' => self::ONLY_DESKTOP,
                'render' => Standard::VISIBILITY,
            ],
        ];
    }

    /**
     * Available actions on each row
     */
    public function actions(): array
    {
        return [self::ACTION_EDIT, self::ACTION_DELETE];
    }
}
