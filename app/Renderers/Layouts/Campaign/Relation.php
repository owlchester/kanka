<?php

namespace App\Renderers\Layouts\Campaign;

use App\Models\Relation as RelationModel;
use App\Renderers\Layouts\Column;
use App\Renderers\Layouts\Columns\Standard;
use App\Renderers\Layouts\Layout;

class Relation extends Layout
{
    /**
     * Available columns
     *
     * @return Column[]
     */
    public function columns(): array
    {
        return [
            Column::make('owner.name', __('entities/relations.fields.owner'))
                ->render(Standard::ENTITYLINK, 'owner'),
            Column::make('target.name', __('entities/relations.fields.target'))
                ->render(Standard::ENTITYLINK, 'target'),
            Column::make('relation', __('entities/relations.fields.role'))
                ->desktopOnly()
                ->render(function (RelationModel $model) {
                    $text = e($model->relation);
                    if ($model->hasKinship()) {
                        $text .= view('entities.pages.relations.kinship', ['relation' => $model])->render();
                    }
                    if (empty($model->colour)) {
                        return $text;
                    }

                    $html = '<div class="flex items-center gap-1">';
                    $colour = '<div class="flex-0 w-5 h-5 inline-block rounded-2xl items-center justify-center" style="background-color: ' . e($model->colour) . '; "></div>';

                    return $html . $colour . '<div class="grow">' . $text . '</div></div>';
                }),
            Column::make('mirror_id', '<i class="fa-regular fa-link" title="' . __('entities/relations.hints.mirrored.title') . '" aria-hidden="true"></i><span class="sr-only">' . __('entities/relations.hints.mirrored.title') . '</span>')
                ->desktopOnly()
                ->render(function (RelationModel $model) {
                    return $model->isMirrored()
                        ? '<i class="fa-regular fa-link" aria-hidden="true" data-toggle="tooltip" data-title="' . __('entities/relations.hints.mirrored.title') . '"></i>'
                        : '';
                }),
            Column::make('is_pinned', '<i class="fa-regular fa-thumbtack" title="' . __('entities/relations.fields.is_star') . '" aria-hidden="true"></i><span class="sr-only">' . __('entities/relations.fields.is_star') . '</span>')
                ->desktopOnly()
                ->render(function (RelationModel $model) {
                    return $model->isPinned()
                        ? '<i class="fa-regular fa-thumbtack" aria-hidden="true"></i><span class="sr-only">' . __('entities/relations.fields.is_star') . '</span>'
                        : '';
                }),
            Column::make('attitude', __('entities/relations.fields.attitude'))
                ->desktopOnly(),
            Column::make('visibility_id', '<i class="fa-regular fa-eye" title="' . __('crud.fields.visibility') . '" aria-hidden="true"></i><span class="sr-only">' . __('crud.fields.visibility') . '</span>')
                ->desktopOnly()
                ->render(Standard::VISIBILITY),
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
