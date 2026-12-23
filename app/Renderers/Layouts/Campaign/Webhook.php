<?php

namespace App\Renderers\Layouts\Campaign;

use App\Models\Webhook as WebhookModel;
use App\Renderers\Layouts\Column;
use App\Renderers\Layouts\Layout;
use Illuminate\Support\Str;

class Webhook extends Layout
{
    /**
     * Available columns
     *
     * @return Column[]
     */
    public function columns(): array
    {
        return [
            Column::make('action', __('campaigns/webhooks.fields.event'))
                ->render(fn (WebhookModel $model) => $model->actionKey()),
            Column::make('type', __('campaigns/webhooks.fields.type'))
                ->render(fn (WebhookModel $model) => $model->typeKey()),
            Column::make('message', __('campaigns/webhooks.fields.message'))
                ->sortable(false)
                ->render(function (WebhookModel $model) {
                    return '<div data-toggle="tooltip" data-title="' . nl2br($model->message) . '" data-html="1">'
                        . Str::limit(strip_tags($model->message ?? ''), 30)
                        . '</div>';
                }),
            Column::make('url', __('campaigns/webhooks.fields.url'))
                ->sortable(false)
                ->render(function (WebhookModel $model) {
                    return '<div data-toggle="tooltip" data-title="' . $model->url . '">'
                        . $model->shortUrl()
                        . '</div>';
                }),
            Column::make('status', __('campaigns/webhooks.fields.enabled'))
                ->render(function (WebhookModel $model) {
                    if ($model->status) {
                        return '<i class="fa-regular fa-check-circle" aria-hidden="true"></i><span class="sr-only">' . __('campaigns/webhooks.fields.enabled') . '</span>';
                    }

                    return '';
                }),
        ];
    }

    /**
     * Available actions on each row
     */
    public function actions(): array
    {
        return [
            'update' => [
                'label' => 'crud.update',
                'icon' => 'fa-regular fa-edit',
                'route' => 'webhooks.edit',
            ],
            'test' => [
                'label' => 'campaigns/webhooks.actions.test',
                'icon' => 'fa-regular fa-webhook',
                'route' => 'webhooks.test',
            ],
            'disable' => [
                'can' => 'disable',
                'route' => 'webhooks.toggle',
                'label' => 'campaigns/webhooks.actions.bulks.disable',
                'icon' => 'fa-regular fa-ban',
            ],
            'enable' => [
                'can' => 'enable',
                'route' => 'webhooks.toggle',
                'label' => 'campaigns/webhooks.actions.bulks.enable',
                'icon' => 'fa-regular fa-check',
            ],
            Layout::ACTION_DELETE,
        ];
    }

    public function bulks(): array
    {
        return [
            [
                'action' => 'enable',
                'label' => 'campaigns/webhooks.actions.bulks.enable',
                'icon' => 'fa-regular fa-check',
                'can' => 'campaign:update',
            ],
            [
                'action' => 'disable',
                'label' => 'campaigns/webhooks.actions.bulks.disable',
                'icon' => 'fa-regular fa-ban',
                'can' => 'campaign:update',
            ],
            self::ACTION_DELETE,
        ];
    }
}
