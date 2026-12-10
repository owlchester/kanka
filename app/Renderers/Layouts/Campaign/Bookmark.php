<?php

namespace App\Renderers\Layouts\Campaign;

use App\Models\Bookmark as BookmarkModel;
use App\Renderers\Layouts\Layout;

class Bookmark extends Layout
{
    /**
     * Available columns
     *
     * @return array[]
     */
    public function columns(): array
    {
        return [
            'name' => [
                'key' => 'name',
                'label' => __('crud.fields.name'),
                'render' => function (BookmarkModel $model) {
                    return '<a href="' . route('bookmarks.edit', [$this->campaign, $model]) . '" class="text-link font-medium">' . e($model->name) . '</a>';
                },
            ],
            'position' => [
                'key' => 'position',
                'label' => __('bookmarks.fields.position'),
                'class' => self::ONLY_DESKTOP,
            ],
            'type' => [
                'label' => __('crud.fields.type'),
                'class' => self::ONLY_DESKTOP,
                'render' => function (BookmarkModel $model) {
                    if ($model->isDashboard()) {
                        return '<i class="fa-regular fa-th-large"></i> ' . __('bookmarks.fields.dashboard');
                    } elseif ($model->isEntity()) {
                        return '<i class="fa-regular fa-star"></i> ' . __('entities.entry');
                    } elseif ($model->isList()) {
                        return '<i class="fa-regular fa-th-list"></i> ' . __('crud.fields.category');
                    } elseif ($model->isRandom()) {
                        return '<i class="fa-regular fa-question"></i> ' . __('dashboards/widgets/random.name');
                    }

                    return '';
                },
            ],
            'target' => [
                'label' => __('bookmarks.fields.target'),
                'class' => self::ONLY_DESKTOP,
                'render' => function (BookmarkModel $model) {
                    if ($model->isDashboard()) {
                        return e($model->dashboard->name ?? '');
                    } elseif ($model->isEntity()) {
                        if (! $model->target) {
                            return __('crud.users.unknown');
                        }

                        return '<a href="' . $model->target->url() . '" class="text-link">' . e($model->target->name) . '</a>';
                    } elseif ($model->isList()) {
                        return $model->entityType?->plural() ?? '';
                    } elseif ($model->isRandom()) {
                        return $model->random_entity_type == 'any' ? __('bookmarks.random_types.any') : ($model->randomEntityType?->name() ?? '');
                    }

                    return '';
                },
            ],
            'is_active' => [
                'key' => 'is_active',
                'label' => __('bookmarks.fields.active'),
                'class' => self::ONLY_DESKTOP,
                'render' => function (BookmarkModel $model) {
                    if ($model->is_active) {
                        return '<i class="fa-regular fa-check-circle" aria-hidden="true"></i>';
                    }

                    return '';
                },
            ],
            'is_private' => [
                'key' => 'is_private',
                'label' => '<i class="fa-regular fa-lock" data-title="' . __('crud.fields.is_private') . '" aria-hidden="true" data-toggle="tooltip"></i> <span class="sr-only">' . __('crud.fields.is_private') . '</span>',
                'class' => 'w-14 text-center',
                'visible' => fn () => auth()->check() && auth()->user()->can('admin', $this->campaign),
                'render' => function (BookmarkModel $model) {
                    return $model->is_private
                        ? '<i class="fa-regular fa-lock" data-title="' . __('crud.is_private') . '" aria-hidden="true" data-toggle="tooltip"></i> <span class="sr-only">' . __('crud.is_private') . '</span>'
                        : '';
                },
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
